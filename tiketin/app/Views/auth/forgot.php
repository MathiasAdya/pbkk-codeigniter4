<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-auth"><div class="box"><div class="tk-card p-4 p-md-5">
    <h1 class="h5 fw-bold" style="color:var(--tk-primary)"><i class="bi bi-key"></i> Lupa kata sandi</h1>
    <p class="small text-muted-2">Masukkan email akunmu. Kami kirim tautan untuk mengatur ulang kata sandi (berlaku 30 menit).</p>
    <form action="<?= site_url('auth/forgot-password') ?>" method="post"><?= csrf_field() ?>
        <label class="form-label" for="email">Email</label><input class="form-control<?= invalid('email') ?>" type="email" id="email" name="email" value="<?= esc(old('email')) ?>"><?= field_error('email') ?>
        <button class="btn btn-primary w-100 mt-3">Kirim tautan</button></form>
    <p class="text-center small mt-3 mb-0"><a href="<?= site_url('login') ?>">Kembali ke halaman masuk</a></p>
</div></div></div>
<?= $this->endSection() ?>
