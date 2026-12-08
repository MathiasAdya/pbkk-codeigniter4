<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $b = $booking; ?>
<nav class="small mb-2"><a href="<?= site_url('admin/bookings') ?>"><i class="bi bi-arrow-left"></i> Data pemesanan</a></nav>
<div class="page-head d-flex justify-content-between align-items-end mb-3"><div><h1>Booking <span class="mono"><?= esc($b['booking_code']) ?></span></h1><p><?= esc($b['event_name']) ?> · <?= tgl($b['event_date']) ?></p></div>
    <div class="d-flex gap-2 align-items-center"><?= status_badge($b['status']) ?>
    <?php if ($b['status'] === 'paid'): ?><form method="post" action="<?= site_url('admin/bookings/' . $b['booking_code'] . '/refund') ?>" onsubmit="return confirm('Proses refund? Semua tiket booking ini dibatalkan.')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Refund</button></form><?php endif ?></div></div>
<div class="row g-3">
    <div class="col-lg-5"><div class="tk-card p-4"><h2 class="h6 fw-bold">Pemesan &amp; tagihan</h2>
        <div class="small"><?= esc($b['customer_name']) ?> · <?= esc($b['customer_email']) ?> · <?= esc($b['customer_phone']) ?></div><hr>
        <?php foreach ($items as $it): ?><div class="d-flex justify-content-between small"><span><?= esc($it['ticket_name']) ?> × <?= $it['quantity'] ?></span><span><?= rupiah($it['subtotal']) ?></span></div><?php endforeach ?>
        <div class="d-flex justify-content-between small"><span>Biaya admin</span><span><?= rupiah($b['admin_fee']) ?></span></div>
        <div class="d-flex justify-content-between fw-bold mt-1"><span>Total</span><span><?= rupiah($b['total_amount']) ?></span></div>
        <hr><div class="small text-muted-2">Dibuat <?= tgl($b['booking_date'], true, true) ?> · Batas bayar <?= tgl($b['expired_at'], true, true) ?><?= $b['paid_at'] ? ' · Lunas ' . tgl($b['paid_at'], true, true) : '' ?></div></div></div>
    <div class="col-lg-7"><div class="tk-card p-4 mb-3"><h2 class="h6 fw-bold">Pembayaran</h2><table class="table table-sm small mb-0"><thead><tr><th>Referensi</th><th>Metode</th><th class="tk-money">Nominal</th><th>Status</th><th>Catatan</th></tr></thead><tbody>
        <?php foreach ($payments as $p): ?><tr><td class="mono"><?= esc($p['payment_reference']) ?></td><td><?= esc(method_label($p['payment_method'])) ?></td><td class="tk-money"><?= rupiah($p['amount']) ?></td><td><?= status_badge($p['payment_status']) ?></td><td class="text-muted-2"><?= esc($p['note']) ?><?= $p['verifier_name'] ? ' · diverifikasi ' . esc($p['verifier_name']) : '' ?></td></tr><?php endforeach ?></tbody></table></div>
        <div class="tk-card p-4"><h2 class="h6 fw-bold">E-tiket</h2><table class="table table-sm small mb-0"><thead><tr><th>Kode</th><th>Peserta</th><th>Kategori</th><th>Status</th><th>Check-in</th></tr></thead><tbody>
        <?php foreach ($tickets as $t): ?><tr><td class="mono"><?= esc($t['ticket_code']) ?></td><td><?= esc($t['attendee_name']) ?></td><td><?= esc($t['ticket_name']) ?></td><td><?= status_badge($t['status']) ?></td><td><?= $t['checkin_time'] ? tgl($t['checkin_time'], false, true) : '-' ?></td></tr><?php endforeach ?>
        <?php if (! $tickets): ?><tr><td colspan="5" class="text-muted-2">E-tiket terbit setelah pembayaran lunas.</td></tr><?php endif ?></tbody></table></div></div>
</div>
<?= $this->endSection() ?>
