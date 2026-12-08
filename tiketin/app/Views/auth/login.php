<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-auth"><div class="box">
    <div class="tk-card p-4 p-md-5">
        <div class="text-center mb-4"><span class="tk-logo" style="width:48px;height:48px;font-size:1.4rem"><i class="bi bi-ticket-perforated-fill"></i></span>
            <h1 class="h4 fw-bold mt-3 mb-1" style="color:var(--tk-primary)">Masuk ke TIKETIN</h1><p class="text-muted-2 small mb-0">Satu akun untuk pelanggan, penyelenggara, dan petugas.</p></div>
        <form action="<?= site_url('auth/login') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control<?= invalid('email') ?>" type="email" id="email" name="email" value="<?= esc(old('email')) ?>" autocomplete="username" required><?= field_error('email') ?></div>
            <div class="mb-2"><label class="form-label" for="password">Kata sandi</label><input class="form-control<?= invalid('password') ?>" type="password" id="password" name="password" autocomplete="current-password" required><?= field_error('password') ?></div>
            <div class="text-end mb-3"><a class="small" href="<?= site_url('forgot-password') ?>">Lupa kata sandi?</a></div>
            <button class="btn btn-primary w-100 py-2">Masuk</button>
        </form>
        <p class="text-center small mt-3 mb-0">Belum punya akun? <a href="<?= site_url('register') ?>">Daftar gratis</a></p>
    </div>
    <div class="tk-card p-3 mt-3 small"><b><i class="bi bi-info-circle"></i> Akun demo</b> (sandi <code>Tiketin#2026</code>)
        <div class="row row-cols-2 g-1 mt-1 text-muted-2"><div>admin@tiketin.test</div><div>Super Admin</div><div>organizer@tiketin.test</div><div>Event Organizer</div><div>officer@tiketin.test</div><div>Ticket Officer</div><div>customer@tiketin.test</div><div>Pelanggan</div></div></div>
</div></div>
<?= $this->endSection() ?>
