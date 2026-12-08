<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>
<section class="section gate">
    <div class="container-xl">
        <p class="kicker mono">§ Formulir Keanggotaan</p>
        <h1 class="hero__title">Cetak kartu<br><em>anggotamu.</em></h1>

        <div class="row g-5 mt-1">
            <div class="col-lg-7">
                <form action="<?= base_url('daftar') ?>" method="post" class="letter gate__form" novalidate>
                    <?= csrf_field() ?>
                    <p class="label">Isi dengan huruf cetak</p>
                    <?php
                    $fields = [
                        ['name', 'Nama lengkap', 'text', 'name'],
                        ['email', 'Email', 'email', 'email'],
                        ['phone', 'No. HP (opsional)', 'tel', 'tel'],
                        ['password', 'Kata sandi (min. 8, huruf + angka)', 'password', 'new-password'],
                        ['password_confirm', 'Ulangi kata sandi', 'password', 'new-password'],
                    ];
                    foreach ($fields as [$name, $label, $type, $auto]): ?>
                        <label class="mono" for="<?= $name ?>"><?= $label ?></label>
                        <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" autocomplete="<?= $auto ?>"
                               value="<?= $type === 'password' ? '' : esc(old($name)) ?>"
                               <?= isset($errors[$name]) ? 'aria-invalid="true" aria-describedby="' . $name . '-error"' : '' ?>>
                        <?= view('partials/field_error', ['errors' => $errors, 'field' => $name]) ?>
                    <?php endforeach; ?>

                    <label class="check mono mt-4">
                        <input type="checkbox" name="agree" value="1" <?= old('agree') ? 'checked' : '' ?>>
                        Saya setuju dengan syarat anggota ShopEase.
                    </label>
                    <?= view('partials/field_error', ['errors' => $errors, 'field' => 'agree']) ?>

                    <button class="btn-ink mt-4" type="submit">Cetak kartu →</button>
                    <p class="mono small mt-3 mb-0">Sudah anggota? <a href="<?= base_url('masuk') ?>" class="section__link">Masuk di sini</a></p>
                </form>
            </div>
            <div class="col-lg-5">
                <div class="member-card member-card--ghost">
                    <p class="member-card__brand">Shop<em>Ease</em> · Kartu Anggota</p>
                    <p class="member-card__name">Nama Anda</p>
                    <p class="mono member-card__no">SE-<?= date('y') ?>-??????</p>
                    <div class="barcode"></div>
                    <span class="stamp">Contoh</span>
                </div>
                <ul class="mono small mt-4 perks">
                    <li>Peran awal selalu <b>Pelanggan</b> — tidak bisa dipilih dari form.</li>
                    <li>Kata sandi disimpan sebagai hash bcrypt, bukan teks asli.</li>
                    <li>Satu email untuk satu kartu.</li>
                </ul>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
