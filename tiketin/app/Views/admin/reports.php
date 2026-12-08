<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $qs = http_build_query($filters); ?>
<div class="page-head mb-3"><h1>Laporan</h1><p>Pilih jenis laporan, periode, dan acara, lalu unduh sebagai PDF atau Excel.</p></div>
<form class="tk-card p-3 mb-3 row g-2 align-items-end" method="get">
    <div class="col-lg-3"><label class="form-label">Jenis laporan</label><select class="form-select" name="type"><?php foreach ($types as $k => $v): ?><option value="<?= $k ?>" <?= $filters['type'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
    <div class="col-6 col-lg-2"><label class="form-label">Dari</label><input type="date" class="form-control" name="from" value="<?= esc($filters['from']) ?>"></div>
    <div class="col-6 col-lg-2"><label class="form-label">Sampai</label><input type="date" class="form-control" name="to" value="<?= esc($filters['to']) ?>"></div>
    <div class="col-lg-3"><label class="form-label">Acara</label><select class="form-select" name="event_id"><option value="0">Semua acara</option><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $filters['event_id'] === (int) $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?></select></div>
    <div class="col-lg-2 d-grid"><button class="btn btn-navy"><i class="bi bi-funnel"></i> Tampilkan</button></div>
</form>
<div class="tk-card p-0 overflow-hidden">
    <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-2"><div><b><?= esc($report['title']) ?></b> <span class="small text-muted-2">· <?= tgl($report['from'], false) ?> – <?= tgl($report['to'], false) ?> · <?= count($report['rows']) ?> baris</span></div>
        <div class="d-flex gap-2"><a class="btn btn-sm btn-outline-danger" href="<?= site_url('admin/reports/export/pdf?' . $qs) ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
            <a class="btn btn-sm btn-outline-success" href="<?= site_url('admin/reports/export/xlsx?' . $qs) ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a></div></div>
    <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><?php foreach ($report['columns'] as $i => $c): ?><th class="<?= $i === 0 ? 'ps-3' : '' ?> <?= in_array($i, $report['money'], true) ? 'tk-money' : '' ?>"><?= esc($c) ?></th><?php endforeach ?></tr></thead><tbody>
    <?php foreach ($report['rows'] as $row): ?><tr><?php foreach ($row as $i => $v): ?><td class="small <?= $i === 0 ? 'ps-3' : '' ?> <?= in_array($i, $report['money'], true) ? 'tk-money' : '' ?>"><?= in_array($i, $report['money'], true) ? rupiah($v) : (in_array($v, ['paid', 'pending', 'failed', 'expired', 'refunded', 'valid', 'used', 'cancelled', 'published', 'draft', 'archived'], true) ? status_badge($v) : esc((string) $v)) ?></td><?php endforeach ?></tr><?php endforeach ?>
    <?php if ($report['totals']): ?><tr class="table-warning fw-bold"><?php foreach ($report['totals'] as $i => $v): ?><td class="small <?= $i === 0 ? 'ps-3' : '' ?> <?= in_array($i, $report['money'], true) ? 'tk-money' : '' ?>"><?= $v === '' ? '' : (in_array($i, $report['money'], true) ? rupiah($v) : esc((string) $v)) ?></td><?php endforeach ?></tr><?php endif ?>
    <?php if (! $report['rows']): ?><tr><td colspan="<?= count($report['columns']) ?>" class="text-center text-muted-2 py-5">Tidak ada data pada periode ini.</td></tr><?php endif ?></tbody></table></div>
</div>
<?= $this->endSection() ?>
