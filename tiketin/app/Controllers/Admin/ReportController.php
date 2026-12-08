<?php

namespace App\Controllers\Admin;

use App\Libraries\Pdf;
use App\Models\ActivityLogModel;
use App\Models\EventModel;
use App\Services\ReportService;

/** Laporan (PRD 4.8): filter periode & acara, ekspor PDF / Excel. */
class ReportController extends AdminController
{
    private function filters(): array
    {
        $type = (string) $this->request->getGet('type');
        $from = (string) $this->request->getGet('from');
        $to   = (string) $this->request->getGet('to');
        $ok   = static fn ($d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

        $f = [
            'type'     => array_key_exists($type, ReportService::TYPES) ? $type : 'sales',
            'from'     => $ok($from) ? $from : date('Y-m-01', strtotime('-1 month')),
            'to'       => $ok($to) ? $to : date('Y-m-d', strtotime('+3 months')),
            'event_id' => (int) $this->request->getGet('event_id'),
        ];
        if ($f['from'] > $f['to']) {
            [$f['from'], $f['to']] = [$f['to'], $f['from']];
        }

        return $f;
    }

    public function index(): string
    {
        $f = $this->filters();

        return view('admin/reports', ['title' => 'Laporan', 'filters' => $f, 'types' => ReportService::TYPES,
            'report' => (new ReportService())->build($f, $this->user()),
            'events' => (new EventModel())->accessibleFor($this->user())]);
    }

    public function export(string $format)
    {
        $f      = $this->filters();
        $report = (new ReportService())->build($f, $this->user());
        $name   = 'TIKETIN-' . $f['type'] . '-' . $f['from'] . '_' . $f['to'];
        ActivityLogModel::record($this->user()['id'], 'report.export', "Ekspor laporan {$report['title']} ({$format})");

        if ($format === 'pdf') {
            $bytes = Pdf::render('pdf/report', ['report' => $report, 'by' => $this->user()['name']], 'landscape');

            return $this->response->download($name . '.pdf', $bytes, true);
        }
        if ($format === 'xlsx') {
            return $this->response->download($name . '.xlsx', ReportService::xlsx($report), true);
        }

        throw $this->notFound();
    }
}
