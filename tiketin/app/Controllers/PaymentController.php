<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Services\PaymentService;
use Config\Tiketin;
use DomainException;

class PaymentController extends BaseController
{
    /** POST /customer/payments — FR-037 membuat transaksi pembayaran. */
    public function store()
    {
        $booking = (new BookingModel())->findByCode((string) $this->request->getPost('booking_code'));
        if ($booking === null || (int) $booking['user_id'] !== $this->user()['id']) {
            throw $this->notFound('Booking tidak ditemukan.');
        }
        $method = (string) $this->request->getPost('method');

        try {
            $payment = (new PaymentService())->create($booking, $method);
        } catch (DomainException $e) {
            return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))->with('error', $e->getMessage());
        }

        if (config(Tiketin::class)->paymentMethods[$method]['gateway']) {
            return redirect()->to(site_url('sandbox/pay/' . $payment['payment_reference']));
        }

        return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']) . '#bayar')
            ->with('success', 'Silakan transfer lalu unggah bukti pembayaran.');
    }

    /** POST /customer/payments/{ref}/proof — unggah bukti transfer manual. */
    public function proof(string $ref)
    {
        $payment = (new PaymentModel())->findByReference($ref);
        if ($payment === null || (int) $payment['user_id'] !== $this->user()['id']) {
            throw $this->notFound();
        }
        $rules = ['proof' => ['label' => 'Bukti transfer', 'rules' => 'uploaded[proof]|max_size[proof,2048]|is_image[proof]|mime_in[proof,image/jpeg,image/png,image/webp]|ext_in[proof,jpg,jpeg,png,webp]']];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        try {
            (new PaymentService())->attachProof($payment, $this->request->getFile('proof'));
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Bukti transfer terkirim. Tiket terbit setelah diverifikasi pengelola.');
    }

    /**
     * POST /webhooks/payment — FR-039/040. Tidak memakai sesi/CSRF; keabsahan dari signature.
     */
    public function webhook()
    {
        $payload = $this->request->getJSON(true);
        if (! is_array($payload)) {
            $payload = $this->request->getPost() ?: [];
        }
        [$status, $message] = (new PaymentService())->handleNotification($payload);

        return $this->response->setStatusCode($status)->setJSON(['status' => $status, 'message' => $message]);
    }
}
