<?php

namespace App\Controllers\Admin;

use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Services\PaymentService;
use DomainException;

class BookingController extends AdminController
{
    public function index(): string
    {
        $f     = ['q' => (string) $this->request->getGet('q'), 'status' => (string) $this->request->getGet('status'),
            'event_id' => (int) $this->request->getGet('event_id')];
        $model = new BookingModel();

        return view('admin/bookings/index', ['title' => 'Data Pemesanan', 'bookings' => $model->filtered($f, $this->user())->paginate(15),
            'pager' => $model->pager, 'filters' => $f, 'events' => (new EventModel())->accessibleFor($this->user())]);
    }

    public function show(string $code): string
    {
        $booking = $this->booking($code);

        return view('admin/bookings/show', ['title' => 'Booking ' . $code, 'booking' => $booking,
            'items' => (new BookingModel())->items((int) $booking['id']),
            'payments' => (new PaymentModel())->withBooking()->where('payments.booking_id', $booking['id'])->orderBy('payments.id', 'DESC')->findAll(),
            'tickets' => (new ETicketModel())->forBooking((int) $booking['id'])]);
    }

    public function refund(string $code)
    {
        $booking = $this->booking($code);

        try {
            (new PaymentService())->refund((int) $booking['id'], $this->user()['id']);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Refund diproses: tiket dibatalkan dan kuota dikembalikan.');
    }

    private function booking(string $code): array
    {
        $booking = (new BookingModel())->findByCode($code);
        if ($booking === null || ! $this->canManageEvent((int) $booking['organizer_id'])) {
            throw $this->notFound('Booking tidak ditemukan.');
        }

        return $booking;
    }
}
