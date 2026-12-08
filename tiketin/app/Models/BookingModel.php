<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table         = 'bookings';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['booking_code', 'user_id', 'event_id', 'booking_date', 'customer_name', 'customer_email',
        'customer_phone', 'subtotal', 'admin_fee', 'discount', 'total_amount', 'status', 'expired_at', 'paid_at'];

    public function withEvent(): self
    {
        return $this->select('bookings.*, events.event_name, events.slug AS event_slug, events.event_date, events.start_time,
                events.end_time, events.venue, events.city, events.poster, events.organizer_id, users.name AS user_name,
                (SELECT COALESCE(SUM(bi.quantity),0) FROM booking_items bi WHERE bi.booking_id = bookings.id) AS ticket_qty', false)
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = bookings.user_id');
    }

    public function findByCode(string $code): ?array
    {
        return $this->withEvent()->where('bookings.booking_code', $code)->first();
    }

    public function items(int $bookingId): array
    {
        $items = db_connect()->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
        foreach ($items as &$item) {
            $item['attendees'] = db_connect()->table('booking_attendees')->where('booking_item_id', $item['id'])
                ->get()->getResultArray();
        }

        return $items;
    }

    /** Filter untuk tabel admin/organizer. */
    public function filtered(array $f, array $user): self
    {
        $this->withEvent();
        if ($user['role'] === 'organizer') {
            $this->where('events.organizer_id', $user['id']);
        }
        if (! empty($f['status'])) {
            $this->where('bookings.status', $f['status']);
        }
        if (! empty($f['event_id'])) {
            $this->where('bookings.event_id', (int) $f['event_id']);
        }
        if (($q = trim($f['q'] ?? '')) !== '') {
            $this->groupStart()->like('bookings.booking_code', $q)->orLike('bookings.customer_name', $q)
                ->orLike('bookings.customer_email', $q)->groupEnd();
        }

        return $this->orderBy('bookings.booking_date', 'DESC')->orderBy('bookings.id', 'DESC');
    }
}
