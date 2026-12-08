<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-auth"><div class="box"><div class="tk-card p-4 p-md-5">
    <h1 class="h5 fw-bold" style="color:var(--tk-primary)">Atur ulang kata sandi</h1>
    <form action="<?= site_url('auth/reset-password') ?>" method="post"><?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= esc($token) ?>">
        <div class="mb-3"><label class="form-label" for="password">Kata sandi baru</label><input class="form-control<?= invalid('password') ?>" type="password" id="password" name="password"><?= field_error('password') ?></div>
        <div class="mb-3"><label class="form-label" for="password_confirm">Ulangi</label><input class="form-control<?= invalid('password_confirm') ?>" type="password" id="password_confirm" name="password_confirm"><?= field_error('password_confirm') ?></div>
        <button class="btn btn-primary w-100">Simpan kata sandi</button></form>
</div></div></div>
<?= $this->endSection() ?>
