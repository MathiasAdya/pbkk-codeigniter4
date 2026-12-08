<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>
<section class="section gate">
    <div class="container-xl">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <p class="kicker mono">§ Pintu Anggota</p>
                <h1 class="hero__title">Tunjukkan<br><em>kartumu.</em></h1>
                <p class="mono mt-4 gate__lead">Masuk untuk membuka Kartu Anggota, riwayat belanja, dan — bagi staf — Dapur ShopEase.</p>

                <div class="receipt receipt--flat mono gate__demo mt-4">
                    <p class="receipt__head">AKUN UJI COBA</p>
                    <p class="receipt__meta">khusus lingkungan development</p>
                    <hr class="receipt__cut">
                    <div class="receipt__line"><span>admin@shopease.id</span><span>Admin#2026</span></div>
                    <div class="receipt__line"><span>operator@shopease.id</span><span>Operator#2026</span></div>
                    <div class="receipt__line"><span>pelanggan@shopease.id</span><span>Pelanggan#2026</span></div>
                    <div class="receipt__line"><span>beku@shopease.id</span><span>(dibekukan)</span></div>
                </div>
            </div>

            <div class="col-lg-6">
                <form action="<?= base_url('masuk') ?>" method="post" class="letter gate__form" novalidate>
                    <?= csrf_field() ?>
                    <span class="stamp">No. Pintu 05</span>
                    <p class="label">Formulir masuk</p>

                    <label class="mono" for="email">Email</label>
                    <input id="email" name="email" type="email" value="<?= esc(old('email')) ?>" autocomplete="username" required autofocus
                           <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>>
                    <?= view('partials/field_error', ['errors' => $errors, 'field' => 'email']) ?>

                    <label class="mono" for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                           <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="password-error"' : '' ?>>
                    <?= view('partials/field_error', ['errors' => $errors, 'field' => 'password']) ?>

                    <button class="btn-ink mt-4" type="submit">Masuk →</button>
                    <p class="mono small mt-3 mb-0">Belum punya kartu? <a href="<?= base_url('daftar') ?>" class="section__link">Daftar jadi anggota</a></p>
                </form>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
