<?php

namespace App\Services;

use App\Models\ActivityLogModel;
use App\Models\BookingModel;
use App\Models\SettingModel;
use CodeIgniter\Database\BaseConnection;
use DomainException;

/**
 * Logika pemesanan: reservasi stok, perhitungan harga, dan pelepasan stok
 * saat booking kedaluwarsa/dibatalkan (PRD 4.4, 8.4, 11.1).
 */
class BookingService
{
    public const MAX_TICKETS_PER_BOOKING = 10;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Total = (Harga × Quantity) + Admin Fee − Discount  (PRD 11.1)
     *
     * @param list<array{price: float|string, quantity: int}> $lines
     */
    public static function price(array $lines, float $adminFee, float $discount = 0): array
    {
        $subtotal = 0.0;
        foreach ($lines as $line) {
            $subtotal += round((float) $line['price'] * (int) $line['quantity'], 2);
        }
        $discount = min($discount, $subtotal + $adminFee);

        return [
            'subtotal'     => $subtotal,
            'admin_fee'    => $adminFee,
            'discount'     => $discount,
            'total_amount' => $subtotal + $adminFee - $discount,
        ];
    }

    /**
     * Membuat booking dan menahan (reserve) stok dalam satu transaksi.
     *
     * @param array<int,int>                 $quantities [ticket_category_id => qty]
     * @param array{name:string,email:string,phone:string} $buyer
     * @param array<int,list<array{name:string,email:string}>> $attendees [ticket_category_id => peserta]
     */
    public function create(int $userId, int $eventId, array $quantities, array $buyer, array $attendees): array
    {
        $quantities = array_filter(array_map('intval', $quantities), static fn ($q) => $q > 0);
        if ($quantities === []) {
            throw new DomainException('Pilih minimal satu tiket.');
        }
        if (array_sum($quantities) > self::MAX_TICKETS_PER_BOOKING) {
            throw new DomainException('Maksimal ' . self::MAX_TICKETS_PER_BOOKING . ' tiket dalam satu pemesanan.');
        }

        $event = $this->db->table('events')->where(['id' => $eventId, 'status' => 'published'])
            ->where('deleted_at', null)->get()->getRowArray();
        if ($event === null || $event['event_date'] < date('Y-m-d')) {
            throw new DomainException('Acara tidak tersedia untuk dipesan.');
        }

        $settings = new SettingModel();
        $timeout  = max(1, (int) $settings->get('payment_timeout_minutes'));
        $fee      = (float) $settings->get('admin_fee');

        $this->db->transBegin();

        try {
            // Kunci baris kategori tiket (urut id agar tidak deadlock) sampai stok selesai ditahan.
            $ids  = array_keys($quantities);
            sort($ids);
            $rows = $this->db->query(
                'SELECT * FROM ticket_categories WHERE event_id = ? AND id IN ? AND deleted_at IS NULL ORDER BY id FOR UPDATE',
                [$eventId, $ids]
            )->getResultArray();
            $rows = array_column($rows, null, 'id');

            $now   = date('Y-m-d H:i:s');
            $lines = [];
            foreach ($quantities as $id => $qty) {
                $t = $rows[$id] ?? throw new DomainException('Kategori tiket tidak ditemukan.');
                $available = (int) $t['quota'] - (int) $t['reserved_qty'] - (int) $t['sold_qty'];

                if ($t['status'] !== 'active') {
                    throw new DomainException("Tiket {$t['ticket_name']} sedang tidak dijual.");
                }
                if ($now < $t['sale_start'] || $now > $t['sale_end']) {
                    throw new DomainException("Penjualan tiket {$t['ticket_name']} di luar periode penjualan.");
                }
                if ($qty > (int) $t['max_per_order']) {
                    throw new DomainException("Tiket {$t['ticket_name']} maksimal {$t['max_per_order']} per pesanan.");
                }
                if ($available < $qty) {
                    throw new DomainException($available <= 0
                        ? "Tiket {$t['ticket_name']} sudah habis."
                        : "Sisa tiket {$t['ticket_name']} hanya {$available}.");
                }
                $people = array_values($attendees[$id] ?? []);
                if (count($people) !== $qty) {
                    throw new DomainException("Data peserta tiket {$t['ticket_name']} belum lengkap.");
                }
                $lines[] = ['ticket' => $t, 'price' => $t['price'], 'quantity' => $qty, 'attendees' => $people];
            }

            $amount = self::price($lines, $fee);
            $code   = $this->newCode();
            $this->db->table('bookings')->insert([
                'booking_code'   => $code,
                'user_id'        => $userId,
                'event_id'       => $eventId,
                'booking_date'   => $now,
                'customer_name'  => $buyer['name'],
                'customer_email' => strtolower($buyer['email']),
                'customer_phone' => $buyer['phone'],
                'status'         => 'pending',
                'expired_at'     => date('Y-m-d H:i:s', strtotime("+{$timeout} minutes")),
                'created_at'     => $now,
                'updated_at'     => $now,
            ] + $amount);
            $bookingId = (int) $this->db->insertID();

            foreach ($lines as $line) {
                $t = $line['ticket'];
                $this->db->table('booking_items')->insert([
                    'booking_id'         => $bookingId,
                    'ticket_category_id' => $t['id'],
                    'ticket_name'        => $t['ticket_name'],
                    'quantity'           => $line['quantity'],
                    'unit_price'         => $t['price'],                       // snapshot harga
                    'subtotal'           => (float) $t['price'] * $line['quantity'],
                ]);
                $itemId = (int) $this->db->insertID();
                foreach ($line['attendees'] as $p) {
                    $this->db->table('booking_attendees')->insert([
                        'booking_item_id' => $itemId,
                        'attendee_name'   => $p['name'],
                        'attendee_email'  => strtolower($p['email']),
                    ]);
                }
                // CHECK (quota >= reserved_qty + sold_qty) menjadi pengaman kedua di database.
                $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?',
                    [$line['quantity'], $t['id']]);
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        ActivityLogModel::record($userId, 'booking.create', "Membuat booking {$code} ({$event['event_name']})");

        return (new BookingModel())->findByCode($code);
    }

    /** Membatalkan semua booking pending yang melewati batas bayar (FR-034). */
    public function expireDue(): int
    {
        $due = $this->db->table('bookings')->select('id')->where('status', 'pending')
            ->where('expired_at <', date('Y-m-d H:i:s'))->get()->getResultArray();

        $n = 0;
        foreach ($due as $row) {
            $n += $this->release((int) $row['id'], 'expired') ? 1 : 0;
        }

        return $n;
    }

    /**
     * Mengubah booking pending menjadi expired/cancelled dan mengembalikan stok yang ditahan.
     * Aman dipanggil bersamaan: booking dikunci dan statusnya dicek ulang.
     */
    public function release(int $bookingId, string $status, ?int $actorId = null): bool
    {
        $this->db->transBegin();

        try {
            $booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
            if ($booking === null || $booking['status'] !== 'pending') {
                $this->db->transRollback();

                return false;
            }

            $items = $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
            foreach ($items as $item) {
                $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty - ? WHERE id = ?',
                    [$item['quantity'], $item['ticket_category_id']]);
            }
            $now = date('Y-m-d H:i:s');
            $this->db->table('bookings')->where('id', $bookingId)->update(['status' => $status, 'updated_at' => $now]);
            $this->db->table('payments')->where(['booking_id' => $bookingId, 'payment_status' => 'pending'])
                ->update(['payment_status' => $status === 'expired' ? 'expired' : 'failed',
                    'note' => $status === 'expired' ? 'Batas waktu pembayaran habis' : 'Booking dibatalkan', 'updated_at' => $now]);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        ActivityLogModel::record($actorId, 'booking.' . $status,
            "Booking {$booking['booking_code']} menjadi {$status}, stok dikembalikan");

        return true;
    }

    private function newCode(): string
    {
        do {
            $code = 'TKN-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        } while ($this->db->table('bookings')->where('booking_code', $code)->countAllResults() > 0);

        return $code;
    }
}
