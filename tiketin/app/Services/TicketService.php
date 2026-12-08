<?php

namespace App\Services;

use App\Models\ActivityLogModel;
use App\Models\ETicketModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Penerbitan e-tiket (PRD 4.6) dan validasi check-in (PRD 4.7, 11.4).
 */
class TicketService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Menerbitkan satu e-tiket per peserta. Idempoten: peserta yang sudah punya tiket dilewati,
     * sehingga notifikasi pembayaran ganda tidak membuat tiket ganda.
     * Dipanggil di dalam transaksi markPaid().
     */
    public function issueForBooking(int $bookingId): int
    {
        $items  = $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
        $issued = 0;

        foreach ($items as $item) {
            $existing  = $this->db->table('e_tickets')->where('booking_item_id', $item['id'])->countAllResults();
            $attendees = $this->db->table('booking_attendees')->where('booking_item_id', $item['id'])
                ->orderBy('id')->get()->getResultArray();

            foreach (array_slice($attendees, $existing) as $p) {
                $this->db->table('e_tickets')->insert([
                    'booking_item_id' => $item['id'],
                    'ticket_code'     => $this->newCode(),
                    'attendee_name'   => $p['attendee_name'],
                    'attendee_email'  => $p['attendee_email'],
                    'qr_token'        => bin2hex(random_bytes(32)),
                    'status'          => 'valid',
                    'issued_at'       => date('Y-m-d H:i:s'),
                ]);
                $issued++;
            }
        }

        return $issued;
    }

    /**
     * Validasi QR saat check-in. Semua percobaan dicatat di check_ins.
     *
     * @return array{ok: bool, code: string, message: string, ticket: ?array}
     */
    public function checkIn(string $scanned, int $eventId, int $officerId): array
    {
        $token  = QRCodeService::extractToken($scanned);
        $ticket = null;
        if ($token !== '') {
            $ticket = (new ETicketModel())->full()
                ->groupStart()->where('e_tickets.qr_token', $token)->orWhere('e_tickets.ticket_code', strtoupper($token))->groupEnd()
                ->first();
        }

        if ($ticket === null) {
            return $this->reject(null, $eventId, $officerId, 'unknown', 'QR tidak dikenali. Tiket tidak terdaftar di TIKETIN.');
        }
        if ((int) $ticket['event_id'] !== $eventId) {
            return $this->reject($ticket, $eventId, $officerId, 'wrong_event', 'Tiket ini untuk acara lain: ' . $ticket['event_name'] . '.');
        }

        $this->db->transBegin();

        try {
            // Kunci baris tiket: dua petugas yang memindai bersamaan akan diproses bergantian.
            $row = $this->db->query('SELECT status, used_at FROM e_tickets WHERE id = ? FOR UPDATE', [$ticket['id']])->getRowArray();

            if ($ticket['booking_status'] !== 'paid') {
                $this->db->transRollback();

                return $this->reject($ticket, $eventId, $officerId, 'unpaid', 'Pembayaran pemesanan ini belum lunas.');
            }
            if ($row['status'] === 'used') {
                $this->db->transRollback();

                return $this->reject($ticket, $eventId, $officerId, 'used',
                    'Tiket sudah digunakan untuk check-in pada ' . date('d/m/Y H:i', strtotime($row['used_at'])) . '.');
            }
            if ($row['status'] !== 'valid') {
                $this->db->transRollback();

                return $this->reject($ticket, $eventId, $officerId, 'cancelled', 'Tiket telah dibatalkan.');
            }

            $now = date('Y-m-d H:i:s');
            $this->db->table('e_tickets')->where('id', $ticket['id'])->update(['status' => 'used', 'used_at' => $now]);
            $this->db->table('check_ins')->insert([
                'e_ticket_id' => $ticket['id'], 'event_id' => $eventId, 'officer_id' => $officerId,
                'checkin_time' => $now, 'status' => 'success', 'success_key' => $ticket['id'],
            ]);
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        ActivityLogModel::record($officerId, 'checkin.success', "Check-in {$ticket['ticket_code']} ({$ticket['attendee_name']})");
        $ticket['status'] = 'used';
        $ticket['checkin_time'] = $now;

        return ['ok' => true, 'code' => 'success', 'message' => 'Check-in berhasil. Selamat datang, ' . $ticket['attendee_name'] . '!', 'ticket' => $ticket];
    }

    private function reject(?array $ticket, int $eventId, int $officerId, string $code, string $message): array
    {
        $this->db->table('check_ins')->insert([
            'e_ticket_id' => $ticket['id'] ?? null, 'event_id' => $eventId, 'officer_id' => $officerId,
            'checkin_time' => date('Y-m-d H:i:s'), 'status' => 'rejected', 'note' => $message,
        ]);

        return ['ok' => false, 'code' => $code, 'message' => $message, 'ticket' => $ticket];
    }

    private function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = 'TX';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while ($this->db->table('e_tickets')->where('ticket_code', $code)->countAllResults() > 0);

        return $code;
    }
}
