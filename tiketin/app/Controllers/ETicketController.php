<?php

namespace App\Controllers;

use App\Libraries\Pdf;
use App\Models\ETicketModel;
use App\Services\QRCodeService;

/** E-tiket pelanggan (FR-048, FR-049, FR-051). */
class ETicketController extends BaseController
{
    public function index(): string
    {
        $tickets = (new ETicketModel())->full()->where('bookings.user_id', $this->user()['id'])
            ->orderBy('events.event_date', 'DESC')->orderBy('e_tickets.id')->findAll();
        $qr = new QRCodeService();
        foreach ($tickets as &$t) {
            $t['qr'] = $t['status'] === 'valid' ? $qr->dataUri($t['qr_token']) : null;
        }

        return view('customer/tickets', ['title' => 'Tiket Saya', 'tickets' => $tickets]);
    }

    public function show(string $code): string
    {
        $ticket       = $this->owned($code);
        $ticket['qr'] = (new QRCodeService())->dataUri($ticket['qr_token']);

        return view('customer/ticket_show', ['title' => 'E-Tiket ' . $ticket['ticket_code'], 't' => $ticket]);
    }

    public function pdf(string $code)
    {
        $ticket       = $this->owned($code);
        $ticket['qr'] = (new QRCodeService())->dataUri($ticket['qr_token'], true);
        $pdf          = Pdf::render('pdf/tickets', ['tickets' => [$ticket], 'booking' => null]);

        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="E-Tiket-' . $ticket['ticket_code'] . '.pdf"')->setBody($pdf);
    }

    /** Tiket hanya bisa dibuka pemiliknya; selain itu 404 agar kode tiket tidak bisa ditebak. */
    private function owned(string $code): array
    {
        $ticket = (new ETicketModel())->full()->where('e_tickets.ticket_code', strtoupper($code))->first();
        if ($ticket === null || (int) $ticket['user_id'] !== $this->user()['id']) {
            throw $this->notFound('E-tiket tidak ditemukan.');
        }

        return $ticket;
    }
}
