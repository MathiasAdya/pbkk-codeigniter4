<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<div class="page-head mb-3"><h1>Data Pemesanan</h1><p>Semua booking beserta status pembayarannya.</p></div>
<form class="tk-card p-3 mb-3 row g-2" method="get">
    <div class="col-md-4"><input class="form-control" name="q" value="<?= esc($filters['q']) ?>" placeholder="Kode booking, nama, atau email"></div>
    <div class="col-md-3"><select class="form-select" name="event_id"><option value="">Semua acara</option><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $filters['event_id'] === (int) $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?></select></div>
    <div class="col-md-3"><select class="form-select" name="status"><option value="">Semua status</option><?php foreach (['pending', 'paid', 'expired', 'cancelled', 'refunded'] as $s): ?><option value="<?= $s ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= strip_tags(status_badge($s)) ?></option><?php endforeach ?></select></div>
    <div class="col-md-2 d-grid"><button class="btn btn-navy">Filter</button></div>
</form>
<div class="tk-card p-0 overflow-hidden"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th class="ps-4">Kode</th><th>Pemesan</th><th>Acara</th><th>Tiket</th><th class="tk-money">Total</th><th>Dibuat</th><th>Status</th><th class="pe-4"></th></tr></thead>
    <tbody><?php foreach ($bookings as $b): ?><tr>
        <td class="ps-4 mono small"><?= esc($b['booking_code']) ?></td><td class="small"><?= esc($b['customer_name']) ?><div class="text-muted-2" style="font-size:.75rem"><?= esc($b['customer_email']) ?></div></td>
        <td class="small"><?= esc($b['event_name']) ?></td><td><?= (int) $b['ticket_qty'] ?></td><td class="tk-money small"><?= rupiah($b['total_amount']) ?></td>
        <td class="small"><?= tgl($b['booking_date'], false, true) ?></td><td><?= status_badge($b['status']) ?></td>
        <td class="pe-4"><a class="btn btn-sm btn-light" href="<?= site_url('admin/bookings/' . $b['booking_code']) ?>">Detail</a></td></tr>
    <?php endforeach ?><?php if (! $bookings): ?><tr><td colspan="8" class="text-center text-muted-2 py-5">Tidak ada data.</td></tr><?php endif ?></tbody></table></div></div>
<div class="mt-3"><?= $pager->links('default', 'tiketin') ?></div>
<?= $this->endSection() ?>
