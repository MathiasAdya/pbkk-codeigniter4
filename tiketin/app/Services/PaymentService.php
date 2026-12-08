<?php

namespace App\Services;

use App\Models\ActivityLogModel;
use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Models\SettingModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Tiketin;
use DomainException;

/**
 * Pembayaran (PRD 4.5, 11.5): membuat transaksi, memproses notifikasi gateway
 * (signature, nominal, transisi status, idempotensi, log), verifikasi manual, dan refund.
 *
 * Payment gateway yang dipakai adalah "TIKETIN Pay Sandbox": gateway tiruan lokal yang
 * mengirim notifikasi bertanda tangan HMAC-SHA512 ke /webhooks/payment, sehingga alurnya
 * sama dengan gateway sungguhan (Midtrans/Xendit) tanpa kredensial merchant.
 */
class PaymentService
{
    /** Status gateway → status pembayaran TIKETIN. */
    public const STATUS_MAP = [
        'settlement' => 'paid',
        'capture'    => 'paid',
        'deny'       => 'failed',
        'failure'    => 'failed',
        'cancel'     => 'failed',
        'expire'     => 'expired',
    ];

    private BaseConnection $db;
    private Tiketin $config;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db     = $db ?? db_connect();
        $this->config = config(Tiketin::class);
    }

    public static function amountString(float|string $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    public function signature(string $reference, string $status, float|string $amount): string
    {
        return hash('sha512', $reference . $status . self::amountString($amount) . $this->config->gatewaySecret);
    }

    /** FR-037: membuat transaksi pembayaran untuk booking pending. */
    public function create(array $booking, string $method): array
    {
        if (! isset($this->config->paymentMethods[$method])) {
            throw new DomainException('Metode pembayaran tidak dikenal.');
        }
        if ($booking['status'] !== 'pending') {
            throw new DomainException('Booking ini tidak menunggu pembayaran.');
        }
        if ($booking['expired_at'] < date('Y-m-d H:i:s')) {
            (new BookingService($this->db))->release((int) $booking['id'], 'expired');
            throw new DomainException('Batas waktu pembayaran sudah habis. Booking dibatalkan dan stok dilepas.');
        }

        $payments = new PaymentModel();
        $existing = $payments->where(['booking_id' => $booking['id'], 'payment_status' => 'pending'])->first();
        if ($existing && $existing['payment_method'] === $method) {
            return $existing;
        }
        if ($existing) {
            // Satu booking boleh punya beberapa percobaan; percobaan lama ditutup.
            $payments->update($existing['id'], ['payment_status' => 'failed', 'note' => 'Diganti metode ' . $this->config->paymentMethods[$method]['label']]);
        }

        $ref = 'PAY-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $payments->insert([
            'booking_id'        => $booking['id'],
            'payment_reference' => $ref,
            'payment_method'    => $method,
            'pay_code'          => $this->payCode($method, $ref),
            'amount'            => $booking['total_amount'],
            'payment_status'    => 'pending',
        ]);
        ActivityLogModel::record((int) $booking['user_id'], 'payment.create', "Membuat pembayaran {$ref} ({$method}) untuk {$booking['booking_code']}");

        return $payments->findByReference($ref);
    }

    private function payCode(string $method, string $ref): string
    {
        return match ($method) {
            'va'      => '8808' . str_pad((string) random_int(0, 999_999_999_999), 12, '0', STR_PAD_LEFT),
            'qris'    => 'QRIS.TIKETIN.' . $ref,
            'ewallet' => 'tiketinpay://checkout/' . $ref,
            default   => (new SettingModel())->get('bank_account'),
        };
    }

    /**
     * FR-039/040/041: memproses notifikasi gateway.
     *
     * @return array{0:int,1:string} [HTTP status, pesan]
     */
    public function handleNotification(array $payload): array
    {
        $ref      = (string) ($payload['payment_reference'] ?? '');
        $status   = (string) ($payload['transaction_status'] ?? '');
        $amount   = (string) ($payload['gross_amount'] ?? '');
        $eventId  = substr((string) ($payload['event_id'] ?? ''), 0, 64) ?: null;
        $given    = (string) ($payload['signature_key'] ?? '');
        $sigValid = $ref !== '' && $this->config->gatewaySecret !== ''
            && hash_equals($this->signature($ref, $status, $amount), $given);

        $payment = $ref !== '' ? (new PaymentModel())->where('payment_reference', $ref)->first() : null;
        $log     = fn (string $result, bool $unique = true) => $this->db->table('payment_logs')->insert([
            'payment_id'       => $payment['id'] ?? null,
            'gateway_event_id' => $unique ? $eventId : null,
            'payload'          => json_encode($payload, JSON_UNESCAPED_SLASHES),
            'signature_valid'  => $sigValid ? 1 : 0,
            'result'           => $result,
            'processed_at'     => date('Y-m-d H:i:s'),
        ]);

        if (! $sigValid) {
            $log('ditolak: signature tidak valid', false);

            return [401, 'Invalid signature'];
        }
        if ($eventId !== null && $this->db->table('payment_logs')->where('gateway_event_id', $eventId)->countAllResults() > 0) {
            $log('diabaikan: notifikasi duplikat (replay)', false);

            return [200, 'Duplicate notification ignored'];
        }
        if ($payment === null) {
            $log('ditolak: referensi tidak ditemukan');

            return [404, 'Payment not found'];
        }
        if (self::amountString($payment['amount']) !== self::amountString($amount)) {
            $log('ditolak: nominal tidak cocok');

            return [422, 'Amount mismatch'];
        }
        $target = self::STATUS_MAP[$status] ?? null;
        if ($target === null) {
            $log('ditolak: status tidak dikenal');

            return [422, 'Unknown status'];
        }

        $result = $target === 'paid' ? $this->markPaid((int) $payment['id']) : $this->markClosed((int) $payment['id'], $target, 'Status dari gateway: ' . $status);
        $log($result);

        return [200, $result];
    }

    /**
     * Pembayaran sukses: booking Paid, stok reserved → sold, e-tiket terbit. Atomik & idempoten.
     */
    public function markPaid(int $paymentId, ?int $verifierId = null): string
    {
        $bookingCode = null;
        $this->db->transBegin();

        try {
            $payment = $this->db->query('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId])->getRowArray();
            $booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$payment['booking_id']])->getRowArray();
            $now     = date('Y-m-d H:i:s');

            if ($payment['payment_status'] === 'paid') {
                $this->db->transRollback();

                return 'diabaikan: pembayaran sudah lunas';
            }
            if (! in_array($payment['payment_status'], ['pending', 'failed'], true)) {
                $this->db->transRollback();

                return 'ditolak: transisi ' . $payment['payment_status'] . ' → paid tidak sah';
            }
            if ($booking['status'] !== 'pending') {
                // Dana masuk setelah booking lunas/kedaluwarsa: dicatat sebagai refund, tidak menerbitkan tiket.
                $this->db->table('payments')->where('id', $paymentId)->update(['payment_status' => 'refunded',
                    'note' => 'Dana dikembalikan: booking berstatus ' . $booking['status'], 'updated_at' => $now]);
                $this->db->transCommit();

                return 'dikembalikan: booking berstatus ' . $booking['status'];
            }

            $this->db->table('payments')->where('id', $paymentId)->update([
                'payment_status' => 'paid', 'paid_at' => $now, 'verified_by' => $verifierId,
                'success_key' => $booking['id'], 'updated_at' => $now,   // unik: satu pembayaran sukses per booking
                'note'        => $verifierId ? 'Bukti transfer disetujui' : $payment['note'],
            ]);
            $this->db->table('bookings')->where('id', $booking['id'])->update(['status' => 'paid', 'paid_at' => $now, 'updated_at' => $now]);
            $this->db->table('payments')->where(['booking_id' => $booking['id'], 'payment_status' => 'pending'])
                ->update(['payment_status' => 'failed', 'note' => 'Booking sudah dibayar dengan ' . $payment['payment_reference']]);

            $items = $this->db->table('booking_items')->where('booking_id', $booking['id'])->get()->getResultArray();
            foreach ($items as $item) {
                $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty - ?, sold_qty = sold_qty + ? WHERE id = ?',
                    [$item['quantity'], $item['quantity'], $item['ticket_category_id']]);
            }
            $issued = (new TicketService($this->db))->issueForBooking((int) $booking['id']);

            $this->db->transCommit();
            $bookingCode = $booking['booking_code'];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        ActivityLogModel::record($verifierId ?? (int) $booking['user_id'], 'payment.paid',
            "Pembayaran {$payment['payment_reference']} lunas, {$issued} e-tiket terbit ({$bookingCode})");

        // FR-050: kirim e-tiket ke email pemesan (kegagalan email tidak membatalkan pembayaran).
        try {
            (new MailService())->sendTickets($bookingCode);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim e-tiket ' . $bookingCode . ': ' . $e->getMessage());
        }

        return 'diproses: lunas, ' . $issued . ' e-tiket terbit';
    }

    /** Pembayaran gagal/kedaluwarsa (FR-043). Booking tetap pending sampai batas waktunya. */
    public function markClosed(int $paymentId, string $status, string $note): string
    {
        $payment = (new PaymentModel())->find($paymentId);
        if ($payment['payment_status'] !== 'pending') {
            return 'diabaikan: status sekarang ' . $payment['payment_status'];
        }
        (new PaymentModel())->update($paymentId, ['payment_status' => $status, 'note' => $note]);

        return 'diproses: ' . $status;
    }

    /** Transfer manual: pelanggan mengunggah bukti; disimpan di luar folder publik. */
    public function attachProof(array $payment, UploadedFile $file): void
    {
        if ($payment['payment_method'] !== 'transfer' || $payment['payment_status'] !== 'pending') {
            throw new DomainException('Bukti transfer hanya untuk pembayaran transfer yang masih menunggu.');
        }
        $name = $file->getRandomName();
        $file->move(WRITEPATH . 'uploads/proofs', $name);
        (new PaymentModel())->update($payment['id'], ['proof_file' => $name, 'note' => 'Bukti transfer diunggah, menunggu verifikasi']);
    }

    /** Verifikasi manual oleh admin/organizer. */
    public function verifyManual(array $payment, int $adminId, bool $approve, string $note = ''): string
    {
        if ($payment['payment_status'] !== 'pending') {
            throw new DomainException('Pembayaran ini sudah diproses.');
        }
        if ($approve) {
            return $this->markPaid((int) $payment['id'], $adminId);
        }
        (new PaymentModel())->update($payment['id'], ['payment_status' => 'failed', 'verified_by' => $adminId,
            'note' => 'Ditolak: ' . ($note ?: 'bukti tidak valid')]);
        ActivityLogModel::record($adminId, 'payment.reject', "Menolak pembayaran {$payment['payment_reference']}");

        return 'ditolak';
    }

    /** Refund booking lunas: tiket dibatalkan, stok sold dikembalikan. */
    public function refund(int $bookingId, int $adminId): void
    {
        $this->db->transBegin();

        try {
            $booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
            if ($booking['status'] !== 'paid') {
                throw new DomainException('Hanya booking lunas yang dapat di-refund.');
            }
            $used = $this->db->table('e_tickets')->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
                ->where('booking_items.booking_id', $bookingId)->where('e_tickets.status', 'used')->countAllResults();
            if ($used > 0) {
                throw new DomainException('Ada tiket yang sudah dipakai check-in, refund tidak dapat diproses.');
            }
            $now   = date('Y-m-d H:i:s');
            $items = $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
            foreach ($items as $item) {
                $this->db->query('UPDATE ticket_categories SET sold_qty = sold_qty - ? WHERE id = ?', [$item['quantity'], $item['ticket_category_id']]);
                $this->db->table('e_tickets')->where('booking_item_id', $item['id'])->update(['status' => 'cancelled']);
            }
            $this->db->table('payments')->where(['booking_id' => $bookingId, 'payment_status' => 'paid'])
                ->update(['payment_status' => 'refunded', 'note' => 'Refund disetujui', 'updated_at' => $now]);
            $this->db->table('bookings')->where('id', $bookingId)->update(['status' => 'refunded', 'updated_at' => $now]);
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
        ActivityLogModel::record($adminId, 'booking.refund', "Refund booking {$booking['booking_code']}");
    }

    /** Payload notifikasi bertanda tangan, persis seperti yang dikirim gateway sandbox. */
    public function sandboxNotification(array $payment, string $gatewayStatus): array
    {
        $amount = self::amountString($payment['amount']);

        return [
            'event_id'           => bin2hex(random_bytes(16)),
            'payment_reference'  => $payment['payment_reference'],
            'transaction_status' => $gatewayStatus,
            'payment_type'       => $payment['payment_method'],
            'gross_amount'       => $amount,
            'transaction_time'   => date('Y-m-d H:i:s'),
            'signature_key'      => $this->signature($payment['payment_reference'], $gatewayStatus, $amount),
        ];
    }

    public static function bookingOf(array $payment): ?array
    {
        return (new BookingModel())->withEvent()->where('bookings.id', $payment['booking_id'])->first();
    }
}
