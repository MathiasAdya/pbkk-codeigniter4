<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<div class="page-head mb-3"><h1>Data Pembayaran</h1><p>Transaksi dari payment gateway dan transfer manual yang perlu diverifikasi.</p></div>
<form class="tk-card p-3 mb-3 row g-2" method="get">
    <div class="col-md-5"><input class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Referensi pembayaran atau kode booking"></div>
    <div class="col-md-5"><select class="form-select" name="status"><option value="">Semua status</option><option value="to_verify" <?= $status === 'to_verify' ? 'selected' : '' ?>>Perlu verifikasi (bukti transfer)</option>
        <?php foreach (['pending', 'paid', 'failed', 'expired', 'refunded'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= strip_tags(status_badge($s)) ?></option><?php endforeach ?></select></div>
    <div class="col-md-2 d-grid"><button class="btn btn-navy">Filter</button></div>
</form>
<div class="tk-card p-0 overflow-hidden"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th class="ps-4">Referensi</th><th>Booking</th><th>Metode</th><th class="tk-money">Nominal</th><th>Status</th><th>Keterangan</th><th class="pe-4">Verifikasi</th></tr></thead>
    <tbody><?php foreach ($payments as $p): ?><tr>
        <td class="ps-4 mono small"><?= esc($p['payment_reference']) ?><div class="text-muted-2" style="font-size:.72rem"><?= tgl($p['created_at'], false, true) ?></div></td>
        <td class="small"><a href="<?= site_url('admin/bookings/' . $p['booking_code']) ?>" class="mono"><?= esc($p['booking_code']) ?></a><div class="text-muted-2" style="font-size:.75rem"><?= esc($p['event_name']) ?></div></td>
        <td class="small"><?= esc(method_label($p['payment_method'])) ?></td><td class="tk-money small"><?= rupiah($p['amount']) ?></td><td><?= status_badge($p['payment_status']) ?></td>
        <td class="small text-muted-2" style="max-width:220px"><?= esc($p['note']) ?><?= $p['verifier_name'] ? '<br>oleh ' . esc($p['verifier_name']) : '' ?></td>
        <td class="pe-4 text-nowrap"><?php if ($p['payment_method'] === 'transfer' && $p['payment_status'] === 'pending' && $p['proof_file']): ?>
            <a class="btn btn-sm btn-light" href="<?= site_url('admin/payments/' . $p['payment_reference'] . '/proof') ?>" target="_blank"><i class="bi bi-image"></i> Bukti</a>
            <form method="post" action="<?= site_url('admin/payments/' . $p['payment_reference'] . '/verify') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-success" name="decision" value="approve">Setujui</button></form>
            <form method="post" action="<?= site_url('admin/payments/' . $p['payment_reference'] . '/verify') ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="note" value="Bukti tidak sesuai"><button class="btn btn-sm btn-outline-danger" name="decision" value="reject">Tolak</button></form>
        <?php else: ?><span class="text-muted-2 small">—</span><?php endif ?></td></tr>
    <?php endforeach ?><?php if (! $payments): ?><tr><td colspan="7" class="text-center text-muted-2 py-5">Tidak ada data.</td></tr><?php endif ?></tbody></table></div></div>
<div class="mt-3"><?= $pager->links('default', 'tiketin') ?></div>
<?php if ($logs): ?>
<div class="tk-card p-4 mt-4"><h2 class="h6 fw-bold">Log notifikasi payment gateway (payment_logs)</h2>
    <table class="table table-sm small mb-0"><thead><tr><th>Waktu</th><th>Event ID</th><th>Signature</th><th>Hasil</th></tr></thead><tbody>
    <?php foreach ($logs as $l): ?><tr><td><?= tgl($l['processed_at'], false, true) ?></td><td class="mono"><?= esc(substr((string) $l['gateway_event_id'], 0, 12)) ?: '—' ?></td><td><?= $l['signature_valid'] ? '<span class="text-success">valid</span>' : '<span class="text-danger">tidak valid</span>' ?></td><td><?= esc($l['result']) ?></td></tr><?php endforeach ?></tbody></table></div>
<?php endif ?>
<?= $this->endSection() ?>
