<!doctype html>
<html lang="id">
<head><?= view('partials/head') ?></head>
<body>
<?php $me = current_user(); $r = $me['role']; ?>
<div class="tk-panel">
    <aside class="tk-side">
        <a class="brand" href="<?= site_url('/') ?>"><span class="tk-logo"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN</a>
        <?php if ($r !== 'officer'): ?>
            <a class="item<?= nav_active('admin/dashboard') ?>" href="<?= site_url('admin/dashboard') ?>"><i class="bi bi-speedometer2"></i>Dashboard</a>
            <div class="group">Acara &amp; Tiket</div>
            <a class="item<?= nav_active('admin/events') ?>" href="<?= site_url('admin/events') ?>"><i class="bi bi-calendar-event"></i>Acara</a>
            <?php if ($r === 'super_admin'): ?><a class="item<?= nav_active('admin/categories') ?>" href="<?= site_url('admin/categories') ?>"><i class="bi bi-tags"></i>Kategori Acara</a><?php endif ?>
            <div class="group">Transaksi</div>
            <a class="item<?= nav_active('admin/bookings') ?>" href="<?= site_url('admin/bookings') ?>"><i class="bi bi-receipt"></i>Pemesanan</a>
            <a class="item<?= nav_active('admin/payments') ?>" href="<?= site_url('admin/payments') ?>"><i class="bi bi-credit-card"></i>Pembayaran</a>
            <a class="item<?= nav_active('admin/tickets') ?>" href="<?= site_url('admin/tickets') ?>"><i class="bi bi-qr-code"></i>E-Tiket</a>
        <?php endif ?>
        <div class="group">Kehadiran</div>
        <a class="item<?= uri_string() === 'admin/checkin' ? ' active' : '' ?>" href="<?= site_url('admin/checkin') ?>"><i class="bi bi-upc-scan"></i>Check-in QR</a>
        <a class="item<?= nav_active('admin/checkin/history') ?>" href="<?= site_url('admin/checkin/history') ?>"><i class="bi bi-clock-history"></i>Riwayat Check-in</a>
        <?php if ($r !== 'officer'): ?>
            <div class="group">Analitik</div>
            <a class="item<?= nav_active('admin/reports') ?>" href="<?= site_url('admin/reports') ?>"><i class="bi bi-file-earmark-bar-graph"></i>Laporan</a>
        <?php endif ?>
        <?php if ($r === 'super_admin'): ?>
            <div class="group">Sistem</div>
            <a class="item<?= nav_active('admin/users') ?>" href="<?= site_url('admin/users') ?>"><i class="bi bi-people"></i>Pengguna</a>
            <a class="item<?= nav_active('admin/settings') ?>" href="<?= site_url('admin/settings') ?>"><i class="bi bi-sliders"></i>Pengaturan</a>
            <a class="item<?= nav_active('admin/activity') ?>" href="<?= site_url('admin/activity') ?>"><i class="bi bi-journal-text"></i>Log Aktivitas</a>
        <?php endif ?>
    </aside>
    <div>
        <div class="tk-top">
            <div class="small text-muted-2"><i class="bi bi-calendar3 me-1"></i><?= tgl(date('Y-m-d')) ?></div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill text-bg-warning"><?= esc($me['role_label']) ?></span>
                <a class="btn btn-sm btn-light" href="<?= site_url('account/profile') ?>"><i class="bi bi-person-circle me-1"></i><?= esc($me['name']) ?></a>
                <form action="<?= site_url('logout') ?>" method="post" class="m-0"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-box-arrow-right"></i> Keluar</button></form>
            </div>
        </div>
        <main class="tk-content">
            <?= view('partials/flash') ?>
            <?= $this->renderSection('content') ?>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
