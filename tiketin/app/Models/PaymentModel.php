<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'payments';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['booking_id', 'payment_reference', 'payment_method', 'pay_code', 'amount', 'payment_status',
        'proof_file', 'note', 'verified_by', 'success_key', 'paid_at'];

    public function withBooking(): self
    {
        return $this->select('payments.*, bookings.booking_code, bookings.customer_name, bookings.status AS booking_status,
                bookings.user_id, bookings.expired_at, events.event_name, events.organizer_id, v.name AS verifier_name')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users v', 'v.id = payments.verified_by', 'left');
    }

    public function findByReference(string $ref): ?array
    {
        return $this->withBooking()->where('payments.payment_reference', $ref)->first();
    }
}
