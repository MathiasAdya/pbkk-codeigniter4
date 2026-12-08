<?php

namespace App\Controllers;

use App\Models\PaymentModel;
use App\Services\PaymentService;

/**
 * "TIKETIN Pay Sandbox": meniru halaman pembayaran payment gateway. Setelah pelanggan
 * memilih hasil (berhasil/gagal), gateway membuat notifikasi bertanda tangan dan
 * mengirimkannya ke handler webhook yang sama dengan POST /webhooks/payment.
 */
class SandboxController extends BaseController
{
    public function pay(string $ref)
    {
        $payment = $this->own($ref);

        return view('sandbox/pay', ['title' => 'TIKETIN Pay Sandbox', 'payment' => $payment,
            'booking' => PaymentService::bookingOf($payment)]);
    }

    public function complete(string $ref)
    {
        $payment = $this->own($ref);
        $status  = $this->request->getPost('result') === 'success' ? 'settlement' : 'deny';
        $service = new PaymentService();
        [$code, $message] = $service->handleNotification($service->sandboxNotification($payment, $status));

        $to = site_url('customer/bookings/' . $payment['booking_code']);
        if ($code !== 200) {
            return redirect()->to($to)->with('error', 'Gateway menolak notifikasi: ' . $message);
        }

        return $status === 'settlement'
            ? redirect()->to($to)->with('success', 'Pembayaran berhasil! E-tiket sudah terbit dan dikirim ke email pemesan.')
            : redirect()->to($to)->with('error', 'Pembayaran gagal. Silakan coba lagi sebelum batas waktu habis.');
    }

    private function own(string $ref): array
    {
        $payment = (new PaymentModel())->findByReference($ref);
        if ($payment === null || (int) $payment['user_id'] !== $this->user()['id']) {
            throw $this->notFound('Transaksi tidak ditemukan.');
        }

        return $payment;
    }
}
