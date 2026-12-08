<!doctype html>
<html lang="id">
<head><?= view('partials/head') ?></head>
<body>
<?php $me = current_user() ?>
<nav class="navbar navbar-expand-lg tk-nav navbar-dark sticky-top py-2">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="<?= site_url('/') ?>"><span class="tk-logo"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN<span class="dot">.</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto ms-lg-4">
                <li class="nav-item"><a class="nav-link<?= nav_active('events') ?>" href="<?= site_url('events') ?>">Jelajahi Acara</a></li>
                <?php if ($me && $me['role'] === 'customer'): ?>
                    <li class="nav-item"><a class="nav-link<?= nav_active('customer/dashboard') ?>" href="<?= site_url('customer/dashboard') ?>">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link<?= nav_active('customer/bookings') ?>" href="<?= site_url('customer/bookings') ?>">Pesanan</a></li>
                    <li class="nav-item"><a class="nav-link<?= nav_active('customer/tickets') ?>" href="<?= site_url('customer/tickets') ?>">Tiket Saya</a></li>
                <?php elseif ($me): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= home_for($me['role']) ?>">Panel Pengelola</a></li>
                <?php endif ?>
            </ul>
            <?php if ($me): ?>
                <div class="dropdown">
                    <button class="btn btn-sm btn-light rounded-pill dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-circle me-1"></i><?= esc($me['name']) ?></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text small text-muted"><?= esc($me['role_label']) ?></span></li>
                        <li><a class="dropdown-item" href="<?= site_url('account/profile') ?>"><i class="bi bi-gear me-2"></i>Profil</a></li>
                        <li><form action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?><button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button></form></li>
                    </ul>
                </div>
            <?php else: ?>
                <a class="btn btn-sm btn-outline-light me-2" href="<?= site_url('login') ?>">Masuk</a>
                <a class="btn btn-sm btn-accent" href="<?= site_url('register') ?>">Daftar</a>
            <?php endif ?>
        </div>
    </div>
</nav>
<?= $this->renderSection('hero') ?>
<main class="<?= $wide ?? false ? '' : 'container py-4' ?>">
    <?= view('partials/flash') ?>
    <?= $this->renderSection('content') ?>
</main>
<footer class="tk-foot mt-5 py-4">
    <div class="container d-flex flex-wrap justify-content-between gap-2 small">
        <div><b class="text-white">TIKETIN</b> · Online Ticket Booking &amp; Management System</div>
        <div>PBKK D · CodeIgniter 4 · &copy; <?= date('Y') ?></div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
