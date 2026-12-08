<?php

namespace App\Controllers\Admin;

use App\Models\PaymentModel;
use App\Services\PaymentService;
use DomainException;

/** Data pembayaran & verifikasi transfer manual. */
class PaymentController extends AdminController
{
    public function index(): string
    {
        $me    = $this->user();
        $model = (new PaymentModel())->withBooking();
        if ($me['role'] === 'organizer') {
            $model->where('events.organizer_id', $me['id']);
        }
        $status = (string) $this->request->getGet('status');
        if ($status === 'to_verify') {
            $model->where('payments.payment_status', 'pending')->where('payments.proof_file IS NOT NULL');
        } elseif ($status !== '') {
            $model->where('payments.payment_status', $status);
        }
        if (($q = trim((string) $this->request->getGet('q'))) !== '') {
            $model->groupStart()->like('payments.payment_reference', $q)->orLike('bookings.booking_code', $q)->groupEnd();
        }
        $payments = $model->orderBy('payments.created_at', 'DESC')->orderBy('payments.id', 'DESC')->paginate(15);
        $logs     = db_connect()->table('payment_logs')->orderBy('id', 'DESC')->limit(8)->get()->getResultArray();

        return view('admin/payments', ['title' => 'Data Pembayaran', 'payments' => $payments, 'pager' => $model->pager,
            'status' => $status, 'q' => $q ?? '', 'logs' => $me['role'] === 'super_admin' ? $logs : []]);
    }

    /** Bukti transfer disimpan di writable/, hanya bisa dilihat pengelola lewat route ini. */
    public function proof(string $ref)
    {
        $payment = $this->payment($ref);
        $path    = WRITEPATH . 'uploads/proofs/' . basename((string) $payment['proof_file']);
        if (! $payment['proof_file'] || ! is_file($path)) {
            throw $this->notFound('Bukti transfer tidak ada.');
        }

        return $this->response->setHeader('Content-Type', mime_content_type($path))->setBody(file_get_contents($path));
    }

    public function verify(string $ref)
    {
        $payment = $this->payment($ref);
        $approve = $this->request->getPost('decision') === 'approve';

        try {
            $result = (new PaymentService())->verifyManual($payment, $this->user()['id'], $approve, (string) $this->request->getPost('note'));
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', $approve ? 'Pembayaran disetujui: ' . $result : 'Pembayaran ditolak.');
    }

    private function payment(string $ref): array
    {
        $payment = (new PaymentModel())->findByReference($ref);
        if ($payment === null || ! $this->canManageEvent((int) $payment['organizer_id'])) {
            throw $this->notFound('Pembayaran tidak ditemukan.');
        }

        return $payment;
    }
}
