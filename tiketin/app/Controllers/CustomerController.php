<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\EventModel;

/** Dashboard pelanggan: ringkasan tiket, pembayaran yang menunggu, dan acara berikutnya. */
class CustomerController extends BaseController
{
    public function index(): string
    {
        $me       = $this->user();
        $bookings = (new BookingModel())->withEvent()->where('bookings.user_id', $me['id'])->orderBy('bookings.id', 'DESC')->findAll();
        $tickets  = (new ETicketModel())->full()->where('bookings.user_id', $me['id'])->where('e_tickets.status', 'valid')
            ->where('events.event_date >=', date('Y-m-d'))->orderBy('events.event_date')->findAll();

        return view('customer/dashboard', [
            'title'     => 'Dashboard',
            'pending'   => array_values(array_filter($bookings, static fn ($b) => $b['status'] === 'pending')),
            'recent'    => array_slice($bookings, 0, 5),
            'tickets'   => $tickets,
            'stats'     => [
                'bookings' => count($bookings),
                'paid'     => count(array_filter($bookings, static fn ($b) => $b['status'] === 'paid')),
                'tickets'  => count($tickets),
                'spent'    => array_sum(array_map(static fn ($b) => $b['status'] === 'paid' ? (float) $b['total_amount'] : 0, $bookings)),
            ],
            'recommend' => (new EventModel())->catalog(['sort' => 'popular'])->findAll(3),
        ]);
    }
}
