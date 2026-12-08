<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'ShopEase') ?></title>
    <meta name="description" content="ShopEase — toko online sederhana untuk belanja tanpa ribet.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,700;0,9..144,900;1,9..144,400;1,9..144,700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/shopease.css') ?>" rel="stylesheet">
</head>
<body>
<?php $active = $active ?? ''; ?>

<div class="ticker" aria-label="Promo">
    <div class="ticker__track">
        <?php for ($i = 0; $i < 2; $i++): ?>
            <span>★ ShopEase Edisi No. 01</span><span>★ Belanja tanpa ribet</span><span>★ Gratis ongkir min. Rp150.000</span><span>★ Pakai kode EASE10</span>
        <?php endfor; ?>
    </div>
</div>

<header class="masthead">
    <div class="container-xl d-flex align-items-center justify-content-between gap-3">
        <a href="<?= base_url('/') ?>" class="brand">Shop<em>Ease</em><sup>®</sup></a>
        <button class="nav-toggle d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka menu">Menu ☰</button>
        <nav id="mainNav" class="collapse d-lg-flex mainnav">
            <a href="<?= base_url('/') ?>" class="<?= $active === 'home' ? 'is-active' : '' ?>"><span>01</span>Beranda</a>
            <a href="<?= base_url('catalog') ?>" class="<?= $active === 'catalog' ? 'is-active' : '' ?>"><span>02</span>Katalog</a>
            <a href="<?= base_url('about') ?>" class="<?= $active === 'about' ? 'is-active' : '' ?>"><span>03</span>Tentang</a>
            <a href="<?= base_url('contact') ?>" class="<?= $active === 'contact' ? 'is-active' : '' ?>"><span>04</span>Kontak</a>
            <?php if ($me = current_user()): ?>
                <a href="<?= base_url('kartu') ?>" class="<?= $active === 'card' ? 'is-active' : '' ?>"><span>05</span>Kartu</a>
                <?php if (in_array($me['role'], ['admin', 'operator'], true)): ?>
                    <a href="<?= base_url('dapur') ?>" class="<?= $active === 'staff' ? 'is-active' : '' ?>"><span>06</span>Dapur</a>
                <?php endif; ?>
                <span class="whoami mono" title="<?= esc($me['email']) ?>">
                    <?= esc(strtok($me['name'], ' ')) ?> <i class="role role--<?= esc($me['role']) ?>"><?= esc(role_label($me['role'])) ?></i>
                </span>
                <form action="<?= base_url('keluar') ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="logout-btn mono">Keluar ↗</button>
                </form>
            <?php else: ?>
                <a href="<?= base_url('masuk') ?>" class="<?= $active === 'login' ? 'is-active' : '' ?>"><span>05</span>Masuk</a>
                <a href="<?= base_url('daftar') ?>" class="cart-pill <?= $active === 'register' ? 'is-active' : '' ?>">Jadi Anggota <b>+</b></a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main>
    <?= view('partials/flash') ?>
    <?= $this->renderSection('content') ?>
</main>

<footer class="colophon">
    <div class="container-xl">
        <div class="row g-4">
            <div class="col-lg-5">
                <p class="colophon__big">Shop<em>Ease</em></p>
                <p class="mono small">Toko online untuk UMKM. Dibangun dengan CodeIgniter 4 — Praktikum PBKK.</p>
            </div>
            <div class="col-6 col-lg-3 mono small">
                <p class="label">Belanja</p>
                <a href="<?= base_url('catalog') ?>">Semua produk</a><br>
                <a href="<?= base_url('catalog?category=Elektronik') ?>">Elektronik</a><br>
                <a href="<?= base_url('catalog?category=Fashion') ?>">Fashion</a><br>
                <a href="<?= base_url('catalog?category=Olahraga') ?>">Olahraga</a>
            </div>
            <div class="col-6 col-lg-4 mono small">
                <p class="label">Toko</p>
                <a href="<?= base_url('about') ?>">Tentang kami</a><br>
                <a href="<?= base_url('contact') ?>">Hubungi kami</a><br>
                <span>Senin–Sabtu · 09.00–17.00 WIB</span>
            </div>
        </div>
        <div class="colophon__bottom mono">
            <span>© <?= date('Y') ?> ShopEase</span>
            <span>Dicetak dengan tinta digital · CI <?= esc(\CodeIgniter\CodeIgniter::CI_VERSION) ?></span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
