<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>
<section class="section">
    <div class="container-xl">
        <p class="kicker mono">§ Kartu Anggota</p>
        <h1 class="hero__title">Halo,<br><em><?= esc(strtok($member['name'], ' ')) ?>.</em></h1>

        <div class="row g-5 mt-1 align-items-start">
            <div class="col-lg-6">
                <div class="member-card member-card--<?= esc($member['role']) ?>">
                    <p class="member-card__brand">Shop<em>Ease</em> · Kartu Anggota</p>
                    <p class="member-card__name"><?= esc($member['name']) ?></p>
                    <p class="mono member-card__no"><?= esc(member_no($member)) ?></p>
                    <div class="barcode"></div>
                    <span class="stamp"><?= esc(role_label($member['role'])) ?></span>
                </div>

                <div class="receipt receipt--flat mono mt-5">
                    <p class="receipt__head">DATA KARTU</p>
                    <hr class="receipt__cut">
                    <div class="receipt__line"><span>Email</span><span><?= esc($member['email']) ?></span></div>
                    <div class="receipt__line"><span>No. HP</span><span><?= esc($member['phone'] ?? '—') ?></span></div>
                    <div class="receipt__line"><span>Peran</span><span><?= esc(role_label($member['role'])) ?></span></div>
                    <div class="receipt__line"><span>Anggota sejak</span><span><?= esc(date('d M Y', strtotime($member['created_at']))) ?></span></div>
                    <div class="receipt__line"><span>Masuk terakhir</span><span><?= esc($member['last_login_at'] ? date('d M Y H:i', strtotime($member['last_login_at'])) : '—') ?></span></div>
                    <hr class="receipt__cut">
                    <div class="receipt__line receipt__total"><span>Status</span><span>AKTIF ✓</span></div>
                </div>
            </div>

            <div class="col-lg-6 d-flex flex-column gap-5">
                <form action="<?= base_url('kartu/profil') ?>" method="post" class="letter" novalidate>
                    <?= csrf_field() ?>
                    <p class="label">Ubah data kartu</p>
                    <label class="mono" for="name">Nama</label>
                    <input id="name" name="name" value="<?= esc(old('name', $member['name'])) ?>">
                    <?= view('partials/field_error', ['errors' => $errors, 'field' => 'name']) ?>
                    <label class="mono" for="phone">No. HP</label>
                    <input id="phone" name="phone" type="tel" value="<?= esc(old('phone', $member['phone'] ?? '')) ?>">
                    <?= view('partials/field_error', ['errors' => $errors, 'field' => 'phone']) ?>
                    <button class="btn-ink mt-4" type="submit">Simpan</button>
                </form>

                <form action="<?= base_url('kartu/sandi') ?>" method="post" class="letter letter--yolk" id="sandi" novalidate>
                    <?= csrf_field() ?>
                    <p class="label">Ganti kata sandi</p>
                    <?php foreach (['current_password' => 'Kata sandi lama', 'new_password' => 'Kata sandi baru', 'new_confirm' => 'Ulangi kata sandi baru'] as $name => $label): ?>
                        <label class="mono" for="<?= $name ?>"><?= $label ?></label>
                        <input id="<?= $name ?>" name="<?= $name ?>" type="password" autocomplete="<?= $name === 'current_password' ? 'current-password' : 'new-password' ?>">
                        <?= view('partials/field_error', ['errors' => $errors, 'field' => $name]) ?>
                    <?php endforeach; ?>
                    <button class="btn-ink mt-4" type="submit">Ganti sandi</button>
                </form>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
