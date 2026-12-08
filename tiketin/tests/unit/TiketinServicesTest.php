<?php

use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\QRCodeService;
use App\Services\ReportService;
use App\Services\TicketService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Unit/integration test aturan bisnis TIKETIN (PRD 12.1 & 12.2) pada database `tiketin_test`.
 *
 * @internal
 */
final class TiketinServicesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = true;
    protected $refresh   = true;
    protected $namespace = 'App';

    private int $customer;
    private int $officer;
    private int $eventId;
    private int $ticketId;
    private BookingService $booking;
    private PaymentService $payment;
    private TicketService $tickets;

    protected function setUp(): void
    {
        parent::setUp();
        $now = date('Y-m-d H:i:s');
        foreach (['super_admin', 'organizer', 'officer', 'customer'] as $r) {
            $this->db->table('roles')->insert(['role_name' => $r, 'label' => ucfirst($r)]);
        }
        $role = array_column($this->db->table('roles')->get()->getResultArray(), 'id', 'role_name');
        $user = function (string $role, string $email) use ($now): int {
            $this->db->table('users')->insert(['role_id' => $role, 'name' => ucfirst(strtok($email, '@')), 'email' => $email,
                'password' => password_hash('x', PASSWORD_DEFAULT), 'phone' => '0812', 'status' => 'active', 'created_at' => $now]);

            return (int) $this->db->insertID();
        };
        $organizer      = $user($role['organizer'], 'org@t.test');
        $this->officer  = $user($role['officer'], 'off@t.test');
        $this->customer = $user($role['customer'], 'cus@t.test');

        $this->db->table('event_categories')->insert(['category_name' => 'Konser', 'slug' => 'konser', 'icon' => 'bi-music', 'created_at' => $now]);
        $this->db->table('events')->insert(['organizer_id' => $organizer, 'category_id' => $this->db->insertID(), 'event_name' => 'Konser Uji',
            'slug' => 'konser-uji', 'description' => 'Uji', 'event_date' => date('Y-m-d', strtotime('+10 days')), 'start_time' => '19:00',
            'end_time' => '21:00', 'venue' => 'Hall', 'city' => 'Surabaya', 'address' => 'Jl. Uji', 'status' => 'published', 'created_at' => $now]);
        $this->eventId = (int) $this->db->insertID();
        $this->db->table('ticket_categories')->insert(['event_id' => $this->eventId, 'ticket_name' => 'Regular', 'price' => 100000,
            'quota' => 3, 'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 2, 'status' => 'active',
            'sale_start' => date('Y-m-d H:i:s', strtotime('-1 day')), 'sale_end' => date('Y-m-d H:i:s', strtotime('+9 days')), 'created_at' => $now]);
        $this->ticketId = (int) $this->db->insertID();
        $this->db->table('settings')->insertBatch([
            ['setting_key' => 'admin_fee', 'setting_value' => '5000'], ['setting_key' => 'payment_timeout_minutes', 'setting_value' => '15']]);

        $this->booking = new BookingService($this->db);
        $this->payment = new PaymentService($this->db);
        $this->tickets = new TicketService($this->db);
    }

    private function book(int $qty): array
    {
        $att = [];
        for ($i = 0; $i < $qty; $i++) {
            $att[$this->ticketId][$i] = ['name' => 'Peserta ' . $i, 'email' => "p{$i}@t.test"];
        }

        return $this->booking->create($this->customer, $this->eventId, [$this->ticketId => $qty],
            ['name' => 'Cus', 'email' => 'cus@t.test', 'phone' => '0812'], $att);
    }

    private function stock(): array
    {
        return $this->db->table('ticket_categories')->select('reserved_qty, sold_qty')->where('id', $this->ticketId)->get()->getRowArray();
    }

    private function paidBooking(): array
    {
        $b = $this->book(2);
        $p = $this->payment->create($this->db->table('bookings')->where('id', $b['id'])->get()->getRowArray(), 'va');
        $this->payment->handleNotification($this->payment->sandboxNotification($p, 'settlement'));

        return [$b, $p];
    }

    public function testPriceFormula(): void
    {
        $r = BookingService::price([['price' => 100000, 'quantity' => 2], ['price' => 250000, 'quantity' => 1]], 5000, 10000);
        $this->assertSame(450000.0, (float) $r['subtotal']);
        $this->assertSame(445000.0, (float) $r['total_amount']); // harga × qty + admin − diskon
    }

    public function testBookingReservesStockAndRejectsOversell(): void
    {
        $b = $this->book(2);
        $this->assertStringStartsWith('TKN-', $b['booking_code']);
        $this->assertSame(['reserved_qty' => '2', 'sold_qty' => '0'], $this->stock());
        $this->seeInDatabase('booking_items', ['booking_id' => $b['id'], 'unit_price' => 100000, 'quantity' => 2]);

        $this->expectException(DomainException::class); // sisa 1, minta 2
        $this->book(2);
    }

    public function testMaxPerOrderEnforced(): void
    {
        $this->db->table('ticket_categories')->where('id', $this->ticketId)->update(['quota' => 50]);
        $this->expectExceptionMessage('maksimal 2 per pesanan');
        $this->book(3);
    }

    public function testExpiredBookingReleasesStock(): void
    {
        $b = $this->book(2);
        $this->db->table('bookings')->where('id', $b['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);
        $this->assertSame(1, $this->booking->expireDue());
        $this->seeInDatabase('bookings', ['id' => $b['id'], 'status' => 'expired']);
        $this->assertSame(['reserved_qty' => '0', 'sold_qty' => '0'], $this->stock());
    }

    public function testCallbackSignatureReplayAndAmount(): void
    {
        $b = $this->book(1);
        $p = $this->payment->create($this->db->table('bookings')->where('id', $b['id'])->get()->getRowArray(), 'qris');

        $forged = $this->payment->sandboxNotification($p, 'settlement');
        $forged['signature_key'] = str_repeat('0', 128);
        $this->assertSame(401, $this->payment->handleNotification($forged)[0]);
        $this->seeInDatabase('bookings', ['id' => $b['id'], 'status' => 'pending']);

        $cheap = $this->payment->sandboxNotification(array_merge($p, ['amount' => 1]), 'settlement');
        $this->assertSame(422, $this->payment->handleNotification($cheap)[0]);

        $ok = $this->payment->sandboxNotification($p, 'settlement');
        $this->assertSame(200, $this->payment->handleNotification($ok)[0]);
        $this->assertSame([200, 'Duplicate notification ignored'], $this->payment->handleNotification($ok));

        $this->seeInDatabase('bookings', ['id' => $b['id'], 'status' => 'paid']);
        $this->assertSame(['reserved_qty' => '0', 'sold_qty' => '1'], $this->stock());
        $this->seeNumRecords(1, 'e_tickets', []);
        $this->seeNumRecords(4, 'payment_logs', []); // semua callback tercatat untuk audit
    }

    public function testPaymentIssuesUniqueTicketsWithQr(): void
    {
        [$b] = $this->paidBooking();
        $rows = $this->db->table('e_tickets')->get()->getResultArray();
        $this->assertCount(2, $rows);
        $this->assertNotSame($rows[0]['qr_token'], $rows[1]['qr_token']);
        $this->assertSame(64, strlen($rows[0]['qr_token']));
        $this->assertSame(0, $this->tickets->issueForBooking($b['id'])); // idempoten
        $this->assertStringStartsWith('data:image/svg+xml', (new QRCodeService())->dataUri($rows[0]['qr_token']));
    }

    public function testCheckInOnceThenRejectReuse(): void
    {
        $this->paidBooking();
        $t = $this->db->table('e_tickets')->get()->getRowArray();

        $first = $this->tickets->checkIn(QRCodeService::payload($t['qr_token']), $this->eventId, $this->officer);
        $this->assertTrue($first['ok']);
        $again = $this->tickets->checkIn($t['ticket_code'], $this->eventId, $this->officer);
        $this->assertFalse($again['ok']);
        $this->assertSame('used', $again['code']);
        $this->assertSame('unknown', $this->tickets->checkIn('TXTIDAKADA', $this->eventId, $this->officer)['code']);
        $other = $this->db->table('events')->where('id', $this->eventId)->get()->getRowArray();
        unset($other['id']);
        $this->db->table('events')->insert(array_merge($other, ['slug' => 'acara-lain', 'event_name' => 'Acara Lain']));
        $this->assertSame('wrong_event', $this->tickets->checkIn($t['ticket_code'], (int) $this->db->insertID(), $this->officer)['code']);
        $this->seeNumRecords(1, 'check_ins', ['status' => 'success']);
    }

    public function testSalesReportTotals(): void
    {
        $this->paidBooking();
        $r = (new ReportService())->build(['type' => 'sales', 'from' => date('Y-m-d'), 'to' => date('Y-m-d'), 'event_id' => 0],
            ['role' => 'super_admin', 'id' => 1]);
        $this->assertCount(1, $r['rows']);
        $this->assertSame(2, (int) $r['totals'][4]);
        $this->assertSame(200000.0, (float) $r['totals'][6]);
    }
}
