<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<nav class="small mb-2"><a href="<?= site_url('customer/tickets') ?>"><i class="bi bi-arrow-left"></i> Tiket saya</a></nav>
<div class="mx-auto" style="max-width:820px">
    <?= view('customer/_eticket', ['t' => $t]) ?>
    <div class="d-flex gap-2 justify-content-center mt-3">
        <a class="btn btn-navy" href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>"><i class="bi bi-file-earmark-pdf"></i> Unduh PDF</a>
        <a class="btn btn-light" href="<?= site_url('customer/bookings/' . $t['booking_code']) ?>">Detail pemesanan</a>
    </div>
    <p class="text-center small text-muted-2 mt-3">E-tiket <?= $t['emailed_at'] ? 'telah dikirim ke ' . esc($t['customer_email']) . ' pada ' . tgl($t['emailed_at'], false, true) : 'belum dikirim lewat email' ?>.</p>
</div>
<?= $this->endSection() ?>
