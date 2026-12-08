<?php

namespace App\Services;

use CodeIgniter\Database\BaseBuilder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Tujuh laporan PRD 4.8 (FR-061 s.d. FR-067) dengan filter periode, acara, dan
 * pembatasan data milik organizer. Hasilnya dipakai tabel web, PDF (Dompdf), dan Excel.
 */
class ReportService
{
    public const TYPES = [
        'events'     => 'Daftar Acara',
        'sales'      => 'Penjualan Tiket',
        'payments'   => 'Transaksi Pembayaran',
        'revenue'    => 'Pendapatan per Acara',
        'categories' => 'Penjualan per Kategori Tiket',
        'attendees'  => 'Daftar Peserta',
        'attendance' => 'Kehadiran Peserta',
    ];

    /**
     * @param array{type:string, from:string, to:string, event_id:int} $f
     * @param array{id:int, role:string} $user
     *
     * @return array{type:string,title:string,from:string,to:string,columns:list<string>,money:list<int>,rows:list<array>,totals:?array}
     */
    public function build(array $f, array $user): array
    {
        $db   = db_connect();
        $from = $f['from'] . ' 00:00:00';
        $to   = $f['to'] . ' 23:59:59';

        $scope = static function (BaseBuilder $b) use ($f, $user): BaseBuilder {
            if ($user['role'] === 'organizer') {
                $b->where('e.organizer_id', $user['id']);
            }
            if (! empty($f['event_id'])) {
                $b->where('e.id', (int) $f['event_id']);
            }

            return $b;
        };

        switch ($f['type']) {
            case 'events':
                $rows = $scope($db->table('events e')
                    ->select("e.event_name, c.category_name, DATE_FORMAT(e.event_date,'%d/%m/%Y') AS tanggal, CONCAT(e.venue, ', ', e.city) AS lokasi, e.status,
                        COALESCE(SUM(t.quota),0) AS kuota, COALESCE(SUM(t.sold_qty),0) AS terjual", false)
                    ->join('event_categories c', 'c.id = e.category_id')
                    ->join('ticket_categories t', 't.event_id = e.id AND t.deleted_at IS NULL', 'left')
                    ->where('e.deleted_at', null)->where('e.event_date >=', $f['from'])->where('e.event_date <=', $f['to'])
                    ->groupBy('e.id')->orderBy('e.event_date'))->get()->getResultArray();
                $cols  = ['Acara', 'Kategori', 'Tanggal', 'Lokasi', 'Status', 'Kuota', 'Terjual'];
                $money = [];
                break;

            case 'sales':
                $rows = $scope($db->table('booking_items bi')
                    ->select("DATE_FORMAT(b.paid_at,'%d/%m/%Y %H:%i') AS waktu, b.booking_code, e.event_name, bi.ticket_name, bi.quantity, bi.unit_price, bi.subtotal", false)
                    ->join('bookings b', 'b.id = bi.booking_id')->join('events e', 'e.id = b.event_id')
                    ->where('b.status', 'paid')->where('b.paid_at >=', $from)->where('b.paid_at <=', $to)
                    ->orderBy('b.paid_at'))->get()->getResultArray();
                $cols  = ['Waktu Bayar', 'Kode Booking', 'Acara', 'Kategori Tiket', 'Qty', 'Harga', 'Subtotal'];
                $money = [5, 6];
                break;

            case 'payments':
                $rows = $scope($db->table('payments p')
                    ->select("DATE_FORMAT(p.created_at,'%d/%m/%Y %H:%i') AS dibuat, p.payment_reference, b.booking_code, e.event_name, UPPER(p.payment_method) AS metode, p.payment_status, p.amount", false)
                    ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id')
                    ->where('p.created_at >=', $from)->where('p.created_at <=', $to)
                    ->orderBy('p.created_at'))->get()->getResultArray();
                $cols  = ['Dibuat', 'Referensi', 'Kode Booking', 'Acara', 'Metode', 'Status', 'Nominal'];
                $money = [6];
                break;

            case 'revenue':
                $rows = $scope($db->table('bookings b')
                    ->select('e.event_name, COUNT(b.id) AS booking_lunas,
                        (SELECT COALESCE(SUM(bi.quantity),0) FROM booking_items bi JOIN bookings b2 ON b2.id = bi.booking_id
                          WHERE b2.event_id = e.id AND b2.status = \'paid\' AND b2.paid_at BETWEEN ' . $db->escape($from) . ' AND ' . $db->escape($to) . ') AS tiket,
                        SUM(b.subtotal) AS penjualan, SUM(b.admin_fee) AS biaya_admin, SUM(b.total_amount) AS total', false)
                    ->join('events e', 'e.id = b.event_id')
                    ->where('b.status', 'paid')->where('b.paid_at >=', $from)->where('b.paid_at <=', $to)
                    ->groupBy('e.id')->orderBy('total', 'DESC'))->get()->getResultArray();
                $cols  = ['Acara', 'Booking Lunas', 'Tiket', 'Penjualan Tiket', 'Biaya Admin', 'Total Pendapatan'];
                $money = [3, 4, 5];
                break;

            case 'categories':
                $rows = $scope($db->table('booking_items bi')
                    ->select('e.event_name, bi.ticket_name, t.price, t.quota, SUM(bi.quantity) AS terjual, SUM(bi.subtotal) AS pendapatan', false)
                    ->join('bookings b', 'b.id = bi.booking_id')->join('events e', 'e.id = b.event_id')
                    ->join('ticket_categories t', 't.id = bi.ticket_category_id')
                    ->where('b.status', 'paid')->where('b.paid_at >=', $from)->where('b.paid_at <=', $to)
                    ->groupBy('bi.ticket_category_id')->orderBy('e.event_name')->orderBy('t.price'))->get()->getResultArray();
                $cols  = ['Acara', 'Kategori Tiket', 'Harga', 'Kuota', 'Terjual', 'Pendapatan'];
                $money = [2, 5];
                break;

            case 'attendees':
                $rows = $scope($db->table('e_tickets et')
                    ->select('et.ticket_code, et.attendee_name, et.attendee_email, e.event_name, bi.ticket_name, b.booking_code, et.status')
                    ->join('booking_items bi', 'bi.id = et.booking_item_id')->join('bookings b', 'b.id = bi.booking_id')
                    ->join('events e', 'e.id = b.event_id')
                    ->where('e.event_date >=', $f['from'])->where('e.event_date <=', $f['to'])
                    ->orderBy('e.event_date')->orderBy('et.attendee_name'))->get()->getResultArray();
                $cols  = ['Kode Tiket', 'Peserta', 'Email', 'Acara', 'Kategori', 'Kode Booking', 'Status'];
                $money = [];
                break;

            case 'attendance':
                $rows = $scope($db->table('events e')
                    ->select("e.event_name, DATE_FORMAT(e.event_date,'%d/%m/%Y') AS tanggal,
                        COUNT(et.id) AS tiket_terbit, SUM(et.status = 'used') AS hadir,
                        SUM(et.status = 'valid') AS belum_hadir,
                        CONCAT(ROUND(100 * SUM(et.status = 'used') / NULLIF(COUNT(et.id), 0), 1), '%') AS persentase", false)
                    ->join('bookings b', "b.event_id = e.id AND b.status = 'paid'")
                    ->join('booking_items bi', 'bi.booking_id = b.id')
                    ->join('e_tickets et', 'et.booking_item_id = bi.id')
                    ->where('e.event_date >=', $f['from'])->where('e.event_date <=', $f['to'])
                    ->groupBy('e.id')->orderBy('e.event_date'))->get()->getResultArray();
                $cols  = ['Acara', 'Tanggal', 'Tiket Terbit', 'Hadir', 'Belum Hadir', 'Kehadiran'];
                $money = [];
                break;

            default:
                throw new \InvalidArgumentException('Jenis laporan tidak dikenal.');
        }

        $rows   = array_map('array_values', $rows);
        $totals = null;
        $sumCols = match ($f['type']) {
            'sales'      => [4, 6],
            'revenue'    => [1, 2, 3, 4, 5],
            'categories' => [4, 5],
            'payments'   => [],
            default      => [],
        };
        if ($sumCols && $rows) {
            $totals = array_fill(0, count($cols), '');
            $totals[0] = 'TOTAL';
            foreach ($sumCols as $c) {
                $totals[$c] = array_sum(array_column($rows, $c));
            }
        }

        return ['type' => $f['type'], 'title' => self::TYPES[$f['type']], 'from' => $f['from'], 'to' => $f['to'],
            'columns' => $cols, 'money' => $money, 'rows' => $rows, 'totals' => $totals];
    }

    /** FR-061..067 format Excel. */
    public static function xlsx(array $r): string
    {
        $book  = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle(mb_substr($r['title'], 0, 31));
        $sheet->setCellValue('A1', 'TIKETIN — Laporan ' . $r['title']);
        $sheet->setCellValue('A2', 'Periode ' . date('d/m/Y', strtotime($r['from'])) . ' s.d. ' . date('d/m/Y', strtotime($r['to'])));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->fromArray($r['columns'], null, 'A4');
        $last = chr(ord('A') + count($r['columns']) - 1);
        $sheet->getStyle("A4:{$last}4")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A4:{$last}4")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('123B72');

        $rows = $r['rows'];
        if ($r['totals']) {
            $rows[] = $r['totals'];
        }
        if ($rows) {
            $sheet->fromArray($rows, null, 'A5', true);
        }
        foreach ($r['money'] as $c) {
            $col = chr(ord('A') + $c);
            $sheet->getStyle("{$col}5:{$col}" . (4 + count($rows)))->getNumberFormat()->setFormatCode('"Rp"#,##0');
        }
        if ($r['totals']) {
            $sheet->getStyle('A' . (4 + count($rows)) . ":{$last}" . (4 + count($rows)))->getFont()->setBold(true);
        }
        foreach (range('A', $last) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        ob_start();
        (new Xlsx($book))->save('php://output');

        return (string) ob_get_clean();
    }
}
