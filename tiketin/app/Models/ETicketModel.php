<?php

namespace App\Models;

use CodeIgniter\Model;

class ETicketModel extends Model
{
    protected $table         = 'e_tickets';
    protected $returnType    = 'array';
    protected $allowedFields = ['booking_item_id', 'ticket_code', 'attendee_name', 'attendee_email', 'qr_token', 'status',
        'issued_at', 'used_at', 'emailed_at'];

    /** Tiket + data acara + booking (dipakai halaman tiket, PDF, dan check-in). */
    public function full(): self
    {
        return $this->select('e_tickets.*, booking_items.ticket_name, bookings.booking_code, bookings.user_id,
                bookings.status AS booking_status, bookings.customer_email, events.id AS event_id, events.event_name,
                events.event_date, events.start_time, events.end_time, events.venue, events.city, events.address,
                events.poster, events.organizer_id,
                (SELECT ci.checkin_time FROM check_ins ci WHERE ci.e_ticket_id = e_tickets.id AND ci.status = \'success\' LIMIT 1) AS checkin_time', false)
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id');
    }

    public function forBooking(int $bookingId): array
    {
        return $this->full()->where('bookings.id', $bookingId)->orderBy('e_tickets.id')->findAll();
    }
}
