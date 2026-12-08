<?php

namespace App\Controllers;

use App\Models\EventModel;

/** Dashboard pengelola (PRD 9.4). Organizer hanya melihat angka acara miliknya. */
class DashboardController extends BaseController
{
    public function index()
    {
        $me = $this->user();
        if ($me['role'] === 'officer') {
            return redirect()->to(site_url('admin/checkin'));
        }
        $db    = db_connect();
        $scope = $me['role'] === 'organizer' ? ' AND e.organizer_id = ' . (int) $me['id'] : '';

        $stats = $db->query("SELECT
                (SELECT COUNT(*) FROM events e WHERE e.deleted_at IS NULL {$scope}) AS events,
                (SELECT COUNT(*) FROM events e WHERE e.deleted_at IS NULL AND e.status = 'published' {$scope}) AS published,
                (SELECT COALESCE(SUM(t.sold_qty),0) FROM ticket_categories t JOIN events e ON e.id = t.event_id WHERE t.deleted_at IS NULL {$scope}) AS sold,
                (SELECT COALESCE(SUM(t.quota - t.sold_qty - t.reserved_qty),0) FROM ticket_categories t JOIN events e ON e.id = t.event_id WHERE t.deleted_at IS NULL AND t.status='active' AND e.status='published' {$scope}) AS available,
                (SELECT COUNT(*) FROM bookings b JOIN events e ON e.id = b.event_id WHERE 1=1 {$scope}) AS bookings,
                (SELECT COUNT(*) FROM bookings b JOIN events e ON e.id = b.event_id WHERE b.status = 'pending' {$scope}) AS pending,
                (SELECT COALESCE(SUM(b.total_amount),0) FROM bookings b JOIN events e ON e.id = b.event_id WHERE b.status = 'paid' {$scope}) AS revenue,
                (SELECT COUNT(*) FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN events e ON e.id = b.event_id WHERE p.payment_status = 'pending' AND p.proof_file IS NOT NULL {$scope}) AS to_verify,
                (SELECT COUNT(*) FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id JOIN bookings b ON b.id = bi.booking_id JOIN events e ON e.id = b.event_id WHERE et.status IN ('valid','used') {$scope}) AS issued,
                (SELECT COUNT(*) FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id JOIN bookings b ON b.id = bi.booking_id JOIN events e ON e.id = b.event_id WHERE et.status = 'used' {$scope}) AS checked_in,
                (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) AS users")->getRowArray();

        // Grafik penjualan 7 hari terakhir (pendapatan & tiket).
        $rows = $db->query("SELECT DATE(b.paid_at) AS d, SUM(b.total_amount) AS amount,
                (SELECT COALESCE(SUM(bi.quantity),0) FROM booking_items bi JOIN bookings b2 ON b2.id = bi.booking_id JOIN events e2 ON e2.id = b2.event_id
                  WHERE b2.status='paid' AND DATE(b2.paid_at) = DATE(b.paid_at) " . str_replace('e.', 'e2.', $scope) . ") AS qty
            FROM bookings b JOIN events e ON e.id = b.event_id
            WHERE b.status = 'paid' AND b.paid_at >= ? {$scope} GROUP BY DATE(b.paid_at)", [date('Y-m-d', strtotime('-6 days'))])->getResultArray();
        $byDay = array_column($rows, null, 'd');
        $chart = ['labels' => [], 'amount' => [], 'qty' => []];
        for ($i = 6; $i >= 0; $i--) {
            $d                 = date('Y-m-d', strtotime("-{$i} days"));
            $chart['labels'][] = tgl($d, false);
            $chart['amount'][] = (float) ($byDay[$d]['amount'] ?? 0);
            $chart['qty'][]    = (int) ($byDay[$d]['qty'] ?? 0);
        }

        $recent = $db->query("SELECT b.booking_code, b.customer_name, b.total_amount, b.status, b.created_at, e.event_name
            FROM bookings b JOIN events e ON e.id = b.event_id WHERE 1=1 {$scope} ORDER BY b.id DESC LIMIT 6")->getResultArray();

        $popular = (new EventModel())->withSummary()->scopedTo($me)->where('events.status', 'published')
            ->orderBy('sold', 'DESC')->findAll(5);

        $attendance = $db->query("SELECT e.event_name, COUNT(et.id) AS issued, SUM(et.status='used') AS used
            FROM events e JOIN bookings b ON b.event_id = e.id AND b.status='paid' JOIN booking_items bi ON bi.booking_id = b.id
            JOIN e_tickets et ON et.booking_item_id = bi.id WHERE 1=1 {$scope} GROUP BY e.id ORDER BY e.event_date LIMIT 5")->getResultArray();

        return view('admin/dashboard', compact('stats', 'chart', 'recent', 'popular', 'attendance') + ['title' => 'Dashboard']);
    }
}
