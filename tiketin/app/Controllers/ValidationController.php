<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Services\TicketService;

/** Check-in QR (PRD 4.7, 9.4 Halaman Officer). */
class ValidationController extends BaseController
{
    public function index(): string
    {
        $me     = $this->user();
        $events = (new EventModel())->accessibleFor($me);
        $sel    = (int) ($this->request->getGet('event') ?: ($events[0]['id'] ?? 0));
        if (! in_array($sel, array_map('intval', array_column($events, 'id')), true)) {
            $sel = (int) ($events[0]['id'] ?? 0);
        }

        return view('admin/checkin', [
            'title'   => 'Check-in Peserta',
            'events'  => $events,
            'eventId' => $sel,
            'summary' => $sel ? $this->summary($sel) : null,
            'history' => $sel ? $this->historyRows($sel, 10) : [],
        ]);
    }

    /** POST JSON: memvalidasi hasil pindai QR / kode tiket. */
    public function validateTicket()
    {
        $eventId = (int) $this->request->getPost('event_id');
        $allowed = array_map('intval', array_column((new EventModel())->accessibleFor($this->user()), 'id'));
        $fresh   = csrf_hash();

        if (! in_array($eventId, $allowed, true)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'Anda tidak ditugaskan pada acara ini.', 'csrf' => $fresh]);
        }
        $result = (new TicketService())->checkIn((string) $this->request->getPost('code'), $eventId, $this->user()['id']);
        $t      = $result['ticket'];

        return $this->response->setJSON([
            'ok'      => $result['ok'],
            'code'    => $result['code'],
            'message' => $result['message'],
            'ticket'  => $t ? [
                'code' => $t['ticket_code'], 'name' => $t['attendee_name'], 'category' => $t['ticket_name'],
                'booking' => $t['booking_code'], 'event' => $t['event_name'], 'status' => $t['status'],
                'checkin_time' => $t['checkin_time'] ? date('d/m/Y H:i', strtotime($t['checkin_time'])) : null,
            ] : null,
            'summary' => $this->summary($eventId),
            'csrf'    => $fresh,
        ]);
    }

    /** FR-060 rekap kehadiran + riwayat scan. */
    public function history(): string
    {
        $events  = (new EventModel())->accessibleFor($this->user());
        $eventId = (int) $this->request->getGet('event');
        if (! in_array($eventId, array_map('intval', array_column($events, 'id')), true)) {
            $eventId = (int) ($events[0]['id'] ?? 0);
        }

        return view('admin/checkin_history', [
            'title'   => 'Riwayat Check-in',
            'events'  => $events,
            'eventId' => $eventId,
            'summary' => $eventId ? $this->summary($eventId) : null,
            'rows'    => $eventId ? $this->historyRows($eventId, 200) : [],
        ]);
    }

    private function summary(int $eventId): array
    {
        $r = db_connect()->query("SELECT COUNT(et.id) AS issued, COALESCE(SUM(et.status='used'),0) AS used
            FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id JOIN bookings b ON b.id = bi.booking_id
            WHERE b.event_id = ? AND b.status = 'paid'", [$eventId])->getRowArray();
        $r['percent'] = $r['issued'] ? round(100 * $r['used'] / $r['issued'], 1) : 0;

        return $r;
    }

    private function historyRows(int $eventId, int $limit): array
    {
        return db_connect()->query("SELECT ci.*, et.ticket_code, et.attendee_name, bi.ticket_name, u.name AS officer_name
            FROM check_ins ci LEFT JOIN e_tickets et ON et.id = ci.e_ticket_id LEFT JOIN booking_items bi ON bi.id = et.booking_item_id
            JOIN users u ON u.id = ci.officer_id WHERE ci.event_id = ? ORDER BY ci.id DESC LIMIT {$limit}", [$eventId])->getResultArray();
    }
}
