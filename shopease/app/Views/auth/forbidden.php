<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="section">
    <div class="container-xl text-center forbidden">
        <span class="forbidden__stamp">403<small>Akses ditolak</small></span>
        <h1 class="section__title mt-5">Lorong ini <em>bukan untukmu.</em></h1>
        <p class="mono mt-3">
            Peran Anda: <b><?= esc(role_label($role)) ?></b> · Dibutuhkan:
            <b><?= esc(implode(' / ', array_map('role_label', $allowed))) ?></b>
        </p>
        <a href="<?= base_url(home_for($role)) ?>" class="btn-ink mt-3">← Kembali ke halamanku</a>
    </div>
</section>
<?= $this->endSection() ?>
