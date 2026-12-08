<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-auth"><div class="box wide"><div class="tk-card p-4 p-md-5">
    <h1 class="h4 fw-bold mb-1" style="color:var(--tk-primary)">Buat akun pelanggan</h1>
    <p class="text-muted-2 small">Gratis. Kamu bisa langsung memesan tiket setelah mendaftar.</p>
    <form action="<?= site_url('auth/register') ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="name">Nama lengkap</label><input class="form-control<?= invalid('name') ?>" id="name" name="name" value="<?= esc(old('name')) ?>"><?= field_error('name') ?></div>
            <div class="col-md-6"><label class="form-label" for="phone">Nomor HP</label><input class="form-control<?= invalid('phone') ?>" id="phone" name="phone" value="<?= esc(old('phone')) ?>" placeholder="08xxxxxxxxxx"><?= field_error('phone') ?></div>
            <div class="col-12"><label class="form-label" for="email">Email</label><input class="form-control<?= invalid('email') ?>" type="email" id="email" name="email" value="<?= esc(old('email')) ?>"><?= field_error('email') ?></div>
            <div class="col-md-6"><label class="form-label" for="password">Kata sandi</label><input class="form-control<?= invalid('password') ?>" type="password" id="password" name="password" autocomplete="new-password"><div class="form-text">Min. 8 karakter, berisi huruf dan angka.</div><?= field_error('password') ?></div>
            <div class="col-md-6"><label class="form-label" for="password_confirm">Ulangi kata sandi</label><input class="form-control<?= invalid('password_confirm') ?>" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password"><?= field_error('password_confirm') ?></div>
            <div class="col-12"><div class="form-check"><input class="form-check-input<?= invalid('terms') ?>" type="checkbox" id="terms" name="terms" value="1" <?= old('terms') ? 'checked' : '' ?>><label class="form-check-label small" for="terms">Saya menyetujui syarat &amp; ketentuan pembelian tiket TIKETIN.</label><?= field_error('terms') ?></div></div>
        </div>
        <button class="btn btn-accent w-100 py-2 mt-4">Daftar</button>
    </form>
    <p class="text-center small mt-3 mb-0">Sudah punya akun? <a href="<?= site_url('login') ?>">Masuk</a></p>
</div></div></div>
<?= $this->endSection() ?>
