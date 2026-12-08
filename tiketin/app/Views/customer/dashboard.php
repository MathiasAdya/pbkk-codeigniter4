<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="page-head mb-4"><h1>Hai, <?= esc(current_user()['name']) ?> 👋</h1><p>Ringkasan pemesanan dan tiketmu.</p></div>
<div class="row g-3 mb-4">
    <?php foreach ([['Pemesanan', $stats['bookings'], 'bi-receipt', '#dbeafe'], ['Lunas', $stats['paid'], 'bi-check2-circle', '#dcfce7'],
                   ['Tiket aktif', $stats['tickets'], 'bi-qr-code', '#fef3c7'], ['Total belanja', rupiah($stats['spent']), 'bi-wallet2', '#ede9fe']] as [$l, $n, $i, $bg]): ?>
        <div class="col-6 col-lg-3"><div class="tk-stat d-flex gap-3 align-items-center"><div class="ico" style="background:<?= $bg ?>"><i class="bi <?= $i ?>"></i></div><div><div class="num"><?= $n ?></div><div class="lbl"><?= $l ?></div></div></div></div>
    <?php endforeach ?>
</div>
<?php foreach ($pending as $b): ?>
    <div class="alert alert-warning rounded-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div><i class="bi bi-hourglass-split"></i> Booking <b><?= esc($b['booking_code']) ?></b> (<?= esc($b['event_name']) ?>) menunggu pembayaran <?= rupiah($b['total_amount']) ?> — batas <?= tgl($b['expired_at'], false, true) ?></div>
        <a class="btn btn-sm btn-accent" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>">Bayar sekarang</a></div>
<?php endforeach ?>
<div class="row g-4">
    <div class="col-lg-7"><div class="tk-card p-4 h-100"><div class="d-flex justify-content-between"><h2 class="h6 fw-bold">Tiket untuk acara mendatang</h2><a class="small" href="<?= site_url('customer/tickets') ?>">Semua tiket</a></div>
        <?php foreach (array_slice($tickets, 0, 4) as $t): ?>
            <a class="d-flex justify-content-between align-items-center py-2 border-bottom text-decoration-none text-reset" href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>">
                <div><div class="fw-semibold small"><?= esc($t['event_name']) ?></div><div class="text-muted-2" style="font-size:.78rem"><?= esc($t['attendee_name']) ?> · <?= esc($t['ticket_name']) ?> · <?= tgl($t['event_date']) ?></div></div>
                <span class="mono small"><?= esc($t['ticket_code']) ?></span></a>
        <?php endforeach ?>
        <?php if (! $tickets): ?><p class="text-muted-2 small mb-0">Belum ada tiket aktif. <a href="<?= site_url('events') ?>">Cari acara</a>.</p><?php endif ?></div></div>
    <div class="col-lg-5"><div class="tk-card p-4 h-100"><h2 class="h6 fw-bold">Pemesanan terakhir</h2>
        <?php foreach ($recent as $b): ?>
            <a class="d-flex justify-content-between align-items-center py-2 border-bottom text-decoration-none text-reset" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>">
                <div><div class="mono small"><?= esc($b['booking_code']) ?></div><div class="text-muted-2" style="font-size:.78rem"><?= esc($b['event_name']) ?></div></div><?= status_badge($b['status']) ?></a>
        <?php endforeach ?>
        <?php if (! $recent): ?><p class="text-muted-2 small mb-0">Belum ada pemesanan.</p><?php endif ?></div></div>
</div>
<h2 class="h6 fw-bold mt-5 mb-3">Rekomendasi untukmu</h2>
<div class="row g-3"><?php foreach ($recommend as $e): ?><div class="col-md-4"><?= view('partials/event_card', ['e' => $e]) ?></div><?php endforeach ?></div>
<?= $this->endSection() ?>
