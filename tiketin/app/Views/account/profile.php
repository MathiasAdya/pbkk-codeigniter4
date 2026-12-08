<?= $this->extend(current_user()['role'] === 'customer' ? 'layouts/public' : 'layouts/panel') ?>
<?= $this->section('content') ?>
<div class="page-head mb-3"><h1>Profil Saya</h1><p>Data akun, kata sandi, dan riwayat aktivitas.</p></div>
<div class="row g-3">
    <div class="col-lg-6">
        <form class="tk-card p-4 mb-3" method="post" action="<?= site_url('account/profile') ?>"><?= csrf_field() ?>
            <h2 class="h6 fw-bold">Data akun</h2>
            <div class="mb-2"><label class="form-label">Email</label><input class="form-control" value="<?= esc($account['email']) ?>" disabled></div>
            <div class="mb-2"><label class="form-label" for="name">Nama</label><input class="form-control<?= invalid('name') ?>" id="name" name="name" value="<?= esc(old('name', $account['name'])) ?>"><?= field_error('name') ?></div>
            <div class="mb-3"><label class="form-label" for="phone">Nomor HP</label><input class="form-control<?= invalid('phone') ?>" id="phone" name="phone" value="<?= esc(old('phone', $account['phone'])) ?>"><?= field_error('phone') ?></div>
            <div class="small text-muted-2 mb-3">Peran: <b><?= esc($account['role_label']) ?></b> · Terdaftar <?= tgl($account['created_at'], false) ?></div>
            <button class="btn btn-primary">Simpan</button>
        </form>
        <form class="tk-card p-4" method="post" action="<?= site_url('account/password') ?>"><?= csrf_field() ?>
            <h2 class="h6 fw-bold">Ubah kata sandi</h2>
            <div class="mb-2"><label class="form-label" for="cp">Kata sandi lama</label><input type="password" class="form-control<?= invalid('current_password') ?>" id="cp" name="current_password"><?= field_error('current_password') ?></div>
            <div class="mb-2"><label class="form-label" for="np">Kata sandi baru</label><input type="password" class="form-control<?= invalid('password') ?>" id="np" name="password"><?= field_error('password') ?></div>
            <div class="mb-3"><label class="form-label" for="pc">Ulangi</label><input type="password" class="form-control<?= invalid('password_confirm') ?>" id="pc" name="password_confirm"><?= field_error('password_confirm') ?></div>
            <button class="btn btn-navy">Ganti kata sandi</button>
        </form>
    </div>
    <div class="col-lg-6"><div class="tk-card p-4"><h2 class="h6 fw-bold">Riwayat aktivitas</h2>
        <ul class="list-unstyled mb-0"><?php foreach ($activity as $a): ?>
            <li class="d-flex gap-3 py-2 border-bottom"><i class="bi bi-dot fs-4 text-primary"></i><div><div class="small fw-semibold"><?= esc($a['description']) ?></div>
                <div class="text-muted-2" style="font-size:.75rem"><?= tgl($a['created_at'], true, true) ?> · <?= esc($a['ip_address']) ?></div></div></li>
        <?php endforeach ?><?php if (! $activity): ?><li class="text-muted-2 small">Belum ada aktivitas.</li><?php endif ?></ul></div></div>
</div>
<?= $this->endSection() ?>
