<?php

namespace App\Controllers;

use App\Libraries\Pdf;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Models\SettingModel;
use App\Models\TicketCategoryModel;
use App\Services\BookingService;
use DomainException;

/** Pemesanan oleh pelanggan (PRD 4.4). */
class BookingController extends BaseController
{
    /** Form data pemesan & peserta setelah memilih tiket di halaman acara. */
    public function checkout(int $eventId)
    {
        $event = (new EventModel())->withSummary()->where('events.id', $eventId)->where('events.status', 'published')->first();
        if ($event === null) {
            throw $this->notFound('Acara tidak ditemukan.');
        }
        $tickets = array_column((new TicketCategoryModel())->forEvent($eventId, true), null, 'id');
        $qty     = array_filter(array_map('intval', (array) ($this->request->getGet('qty') ?? old('qty') ?? [])), static fn ($q) => $q > 0);
        $lines   = [];
        foreach ($qty as $id => $q) {
            if (! isset($tickets[$id])) {
                continue;
            }
            $lines[] = ['ticket' => $tickets[$id], 'price' => $tickets[$id]['price'], 'quantity' => $q];
        }
        if ($lines === []) {
            return redirect()->to(site_url('events/' . $event['slug']))->with('error', 'Pilih jumlah tiket terlebih dahulu.');
        }

        return view('customer/checkout', [
            'title'  => 'Checkout — ' . $event['event_name'],
            'event'  => $event,
            'lines'  => $lines,
            'amount' => BookingService::price($lines, (float) (new SettingModel())->get('admin_fee')),
            'me'     => (new \App\Models\UserModel())->find($this->user()['id']),
            'timeout'=> (new SettingModel())->get('payment_timeout_minutes'),
        ]);
    }

    public function store()
    {
        $eventId = (int) $this->request->getPost('event_id');
        $qty     = array_map('intval', (array) $this->request->getPost('qty'));
        $people  = (array) $this->request->getPost('attendees');

        $rules = [
            'event_id'       => 'required|is_natural_no_zero',
            'customer_name'  => ['label' => 'Nama pemesan', 'rules' => 'required|min_length[3]|max_length[100]'],
            'customer_email' => ['label' => 'Email pemesan', 'rules' => 'required|valid_email'],
            'customer_phone' => ['label' => 'Nomor HP', 'rules' => 'required|regex_match[/^(\+62|62|0)8[0-9]{7,11}$/]'],
        ];
        foreach ($people as $tid => $list) {
            foreach ((array) $list as $i => $p) {
                $n = $i + 1;
                $rules["attendees.{$tid}.{$i}.name"]  = ['label' => "Nama peserta #{$n}", 'rules' => 'required|min_length[3]|max_length[100]'];
                $rules["attendees.{$tid}.{$i}.email"] = ['label' => "Email peserta #{$n}", 'rules' => 'required|valid_email'];
            }
        }
        $back = site_url('customer/checkout/' . $eventId) . '?' . http_build_query(['qty' => $qty]);
        if (! $this->validate($rules)) {
            return redirect()->to($back)->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $booking = (new BookingService())->create($this->user()['id'], $eventId, $qty, [
                'name'  => trim((string) $this->request->getPost('customer_name')),
                'email' => trim((string) $this->request->getPost('customer_email')),
                'phone' => (string) $this->request->getPost('customer_phone'),
            ], array_map(static fn ($l) => array_map(static fn ($p) => ['name' => trim($p['name']), 'email' => trim($p['email'])], (array) $l), $people));
        } catch (DomainException $e) {
            return redirect()->to($back)->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))
            ->with('success', 'Booking ' . $booking['booking_code'] . ' dibuat. Tiket ditahan untukmu, selesaikan pembayaran sebelum batas waktu.');
    }

    /** FR-035 riwayat pemesanan. */
    public function index(): string
    {
        $model = new BookingModel();

        return view('customer/bookings', [
            'title'    => 'Pesanan Saya',
            'bookings' => $model->withEvent()->where('bookings.user_id', $this->user()['id'])->orderBy('bookings.id', 'DESC')->paginate(10),
            'pager'    => $model->pager,
        ]);
    }

    public function show(string $code)
    {
        $booking = $this->owned($code);

        return view('customer/booking_show', [
            'title'    => 'Booking ' . $booking['booking_code'],
            'booking'  => $booking,
            'items'    => (new BookingModel())->items((int) $booking['id']),
            'payments' => (new PaymentModel())->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->findAll(),
            'tickets'  => (new \App\Models\ETicketModel())->forBooking((int) $booking['id']),
            'methods'  => config('Tiketin')->paymentMethods,
            'bank'     => (new SettingModel())->get('bank_account'),
        ]);
    }

    public function cancel(string $code)
    {
        $booking = $this->owned($code);
        if (! (new BookingService())->release((int) $booking['id'], 'cancelled', $this->user()['id'])) {
            return redirect()->back()->with('error', 'Booking ini tidak dapat dibatalkan.');
        }

        return redirect()->back()->with('success', 'Booking dibatalkan dan tiket dikembalikan ke stok.');
    }

    /** FR-044 bukti transaksi (PDF). */
    public function receipt(string $code)
    {
        $booking = $this->owned($code);
        if ($booking['status'] !== 'paid' && $booking['status'] !== 'refunded') {
            return redirect()->back()->with('error', 'Bukti transaksi tersedia setelah pembayaran lunas.');
        }
        $payment = (new PaymentModel())->where('booking_id', $booking['id'])->whereIn('payment_status', ['paid', 'refunded'])
            ->orderBy('id', 'DESC')->first();
        $pdf = Pdf::render('pdf/receipt', ['booking' => $booking, 'items' => (new BookingModel())->items((int) $booking['id']), 'payment' => $payment]);

        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="Bukti-' . $booking['booking_code'] . '.pdf"')->setBody($pdf);
    }

    /** Hanya pemilik booking yang boleh melihat/mengubahnya. */
    private function owned(string $code): array
    {
        $booking = (new BookingModel())->findByCode($code);
        if ($booking === null || (int) $booking['user_id'] !== $this->user()['id']) {
            throw $this->notFound('Booking tidak ditemukan.');
        }

        return $booking;
    }
}
