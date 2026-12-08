<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<div class="page-head mb-3"><h1>E-Tiket Terbit</h1><p>Seluruh e-tiket hasil pembayaran terverifikasi beserta status penggunaannya.</p></div>
<form class="tk-card p-3 mb-3 row g-2" method="get">
    <div class="col-md-6"><input class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Kode tiket, nama peserta, atau kode booking"></div>
    <div class="col-md-4"><select class="form-select" name="status"><option value="">Semua status</option><?php foreach (['valid', 'used', 'cancelled'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= strip_tags(status_badge($s)) ?></option><?php endforeach ?></select></div>
    <div class="col-md-2 d-grid"><button class="btn btn-navy">Filter</button></div></form>
<div class="tk-card p-0 overflow-hidden"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th class="ps-4">Kode tiket</th><th>Peserta</th><th>Acara</th><th>Kategori</th><th>Booking</th><th>Status</th><th class="pe-4">Check-in</th></tr></thead>
    <tbody><?php foreach ($tickets as $t): ?><tr><td class="ps-4 mono small"><?= esc($t['ticket_code']) ?></td><td class="small"><?= esc($t['attendee_name']) ?><div class="text-muted-2" style="font-size:.75rem"><?= esc($t['attendee_email']) ?></div></td>
        <td class="small"><?= esc($t['event_name']) ?></td><td class="small"><?= esc($t['ticket_name']) ?></td><td class="mono small"><?= esc($t['booking_code']) ?></td><td><?= status_badge($t['status']) ?></td><td class="small pe-4"><?= $t['checkin_time'] ? tgl($t['checkin_time'], false, true) : '-' ?></td></tr>
    <?php endforeach ?><?php if (! $tickets): ?><tr><td colspan="7" class="text-center text-muted-2 py-5">Belum ada e-tiket.</td></tr><?php endif ?></tbody></table></div></div>
<div class="mt-3"><?= $pager->links('default', 'tiketin') ?></div>
<?= $this->endSection() ?>
