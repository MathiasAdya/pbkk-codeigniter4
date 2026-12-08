<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<div class="page-head mb-3"><h1>Pengaturan</h1><p>Konfigurasi aplikasi yang berlaku untuk pemesanan berikutnya.</p></div>
<form method="post" class="tk-card p-4" style="max-width:720px" novalidate><?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Nama aplikasi</label><input class="form-control<?= invalid('app_name') ?>" name="app_name" value="<?= esc(old('app_name', $settings['app_name'])) ?>"><?= field_error('app_name') ?></div>
        <div class="col-md-6"><label class="form-label">Email bantuan</label><input class="form-control<?= invalid('support_email') ?>" name="support_email" value="<?= esc(old('support_email', $settings['support_email'])) ?>"><?= field_error('support_email') ?></div>
        <div class="col-md-6"><label class="form-label">Biaya admin per booking (Rp)</label><input type="number" class="form-control<?= invalid('admin_fee') ?>" name="admin_fee" value="<?= esc(old('admin_fee', $settings['admin_fee'])) ?>"><?= field_error('admin_fee') ?></div>
        <div class="col-md-6"><label class="form-label">Batas waktu pembayaran (menit)</label><input type="number" class="form-control<?= invalid('payment_timeout_minutes') ?>" name="payment_timeout_minutes" value="<?= esc(old('payment_timeout_minutes', $settings['payment_timeout_minutes'])) ?>"><div class="form-text">PRD: awal 15 menit, dapat dikonfigurasi.</div><?= field_error('payment_timeout_minutes') ?></div>
        <div class="col-12"><label class="form-label">Rekening transfer manual</label><input class="form-control<?= invalid('bank_account') ?>" name="bank_account" value="<?= esc(old('bank_account', $settings['bank_account'])) ?>"><?= field_error('bank_account') ?></div>
    </div>
    <button class="btn btn-primary mt-4">Simpan pengaturan</button>
</form>
<?= $this->endSection() ?>
