<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="page-head mb-3"><h1>Tiket Saya</h1><p>Tunjukkan QR Code kepada petugas saat check-in. Satu QR = satu kali masuk.</p></div>
<div class="row g-3">
<?php foreach ($tickets as $t): ?>
    <div class="col-xl-6"><?= view('customer/_eticket', ['t' => $t, 'compact' => true]) ?></div>
<?php endforeach ?>
<?php if (! $tickets): ?><div class="col-12"><div class="tk-card p-5 text-center text-muted-2"><i class="bi bi-ticket-perforated fs-1"></i><p class="mt-2 mb-0">Belum ada e-tiket. E-tiket terbit otomatis setelah pembayaran lunas.</p></div></div><?php endif ?>
</div>
<?= $this->endSection() ?>
