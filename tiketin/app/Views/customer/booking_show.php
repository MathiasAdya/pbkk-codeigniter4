<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $b = $booking; $pendingPay = array_values(array_filter($payments, fn ($p) => $p['payment_status'] === 'pending')); ?>
<nav class="small mb-2"><a href="<?= site_url('customer/bookings') ?>"><i class="bi bi-arrow-left"></i> Pesanan saya</a></nav>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div class="page-head"><h1>Booking <span class="mono"><?= esc($b['booking_code']) ?></span></h1><p><?= esc($b['event_name']) ?> · <?= tgl($b['event_date']) ?> <?= jam($b['start_time']) ?> WIB · <?= esc($b['venue']) ?></p></div>
    <div class="fs-5"><?= status_badge($b['status']) ?></div>
</div>
<div class="row g-4">
    <div class="col-lg-7">
        <?php if ($b['status'] === 'pending'): ?>
            <div class="tk-card p-4 mb-3 border-warning" id="bayar">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><div><div class="small text-muted-2">Selesaikan pembayaran dalam</div>
                    <div class="tk-countdown" id="countdown" data-deadline="<?= strtotime($b['expired_at']) * 1000 ?>">--:--</div></div>
                    <div class="text-end"><div class="small text-muted-2">Total tagihan</div><div class="fs-4 fw-bold" style="color:var(--tk-primary)"><?= rupiah($b['total_amount']) ?></div></div></div>
                <hr>
                <?php $transfer = $pendingPay && $pendingPay[0]['payment_method'] === 'transfer' ? $pendingPay[0] : null; ?>
                <?php if ($transfer): ?>
                    <div class="alert alert-light border rounded-3 small"><b>Transfer Bank</b> · Ref <span class="mono"><?= esc($transfer['payment_reference']) ?></span><br>
                        Transfer tepat <b><?= rupiah($transfer['amount']) ?></b> ke <b><?= esc($bank) ?></b>, lalu unggah bukti.
                        <?php if ($transfer['proof_file']): ?><div class="mt-2 text-success"><i class="bi bi-check-circle"></i> Bukti sudah diunggah, menunggu verifikasi pengelola.</div><?php endif ?></div>
                    <?php if (! $transfer['proof_file']): ?>
                        <form method="post" enctype="multipart/form-data" action="<?= site_url('customer/payments/' . $transfer['payment_reference'] . '/proof') ?>" class="d-flex gap-2 mb-3"><?= csrf_field() ?>
                            <input type="file" class="form-control<?= invalid('proof') ?>" name="proof" accept="image/jpeg,image/png,image/webp" aria-label="Bukti transfer"><button class="btn btn-navy text-nowrap">Unggah bukti</button></form><?= field_error('proof') ?>
                    <?php endif ?>
                    <div class="small text-muted-2 mb-2">Atau ganti metode:</div>
                <?php endif ?>
                <form method="post" action="<?= site_url('customer/payments') ?>"><?= csrf_field() ?><input type="hidden" name="booking_code" value="<?= esc($b['booking_code']) ?>">
                    <div class="row g-2">
                    <?php foreach ($methods as $key => $m): ?>
                        <div class="col-sm-6"><input type="radio" class="btn-check" name="method" id="m-<?= $key ?>" value="<?= $key ?>" <?= $key === 'va' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary w-100 text-start rounded-4 py-2" for="m-<?= $key ?>"><i class="bi <?= $m['icon'] ?> me-2"></i><?= esc($m['label']) ?></label></div>
                    <?php endforeach ?></div>
                    <div class="d-flex justify-content-between mt-3">
                        <button class="btn btn-accent px-4"><i class="bi bi-shield-lock"></i> Bayar</button>
                    </div>
                </form>
                <form method="post" action="<?= site_url('customer/bookings/' . $b['booking_code'] . '/cancel') ?>" class="text-end mt-n4" onsubmit="return confirm('Batalkan booking ini? Tiket akan dilepas.')"><?= csrf_field() ?><button class="btn btn-sm btn-link text-danger">Batalkan booking</button></form>
            </div>
        <?php endif ?>
        <?php if ($tickets): ?>
            <div class="tk-card p-4 mb-3"><div class="d-flex justify-content-between"><h2 class="h6 fw-bold">E-tiket (<?= count($tickets) ?>)</h2>
                <?php if ($b['status'] === 'paid'): ?><a href="<?= site_url('customer/bookings/' . $b['booking_code'] . '/receipt') ?>" class="small" target="_blank"><i class="bi bi-file-earmark-pdf"></i> Bukti transaksi</a><?php endif ?></div>
                <?php foreach ($tickets as $t): ?><div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div><span class="mono small"><?= esc($t['ticket_code']) ?></span> · <?= esc($t['attendee_name']) ?> <span class="text-muted-2 small">(<?= esc($t['ticket_name']) ?>)</span></div>
                    <div class="d-flex gap-2 align-items-center"><?= status_badge($t['status']) ?><a class="btn btn-sm btn-light" href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>">Lihat</a></div></div>
                <?php endforeach ?></div>
        <?php endif ?>
        <div class="tk-card p-4"><h2 class="h6 fw-bold">Riwayat pembayaran</h2>
            <table class="table table-sm small mb-0"><thead><tr><th>Referensi</th><th>Metode</th><th>Status</th><th>Catatan</th></tr></thead><tbody>
            <?php foreach ($payments as $p): ?><tr><td class="mono"><?= esc($p['payment_reference']) ?></td><td><?= esc(method_label($p['payment_method'])) ?></td><td><?= status_badge($p['payment_status']) ?></td><td class="text-muted-2"><?= esc($p['note']) ?></td></tr><?php endforeach ?>
            <?php if (! $payments): ?><tr><td colspan="4" class="text-muted-2">Belum ada transaksi pembayaran.</td></tr><?php endif ?></tbody></table></div>
    </div>
    <div class="col-lg-5"><div class="tk-card p-4"><h2 class="h6 fw-bold">Rincian tagihan</h2>
        <?php foreach ($items as $it): ?>
            <div class="d-flex justify-content-between small py-1"><span><?= esc($it['ticket_name']) ?> × <?= $it['quantity'] ?> <span class="text-muted-2">@<?= rupiah($it['unit_price']) ?></span></span><span><?= rupiah($it['subtotal']) ?></span></div>
            <ul class="small text-muted-2 mb-1"><?php foreach ($it['attendees'] as $a): ?><li><?= esc($a['attendee_name']) ?> — <?= esc($a['attendee_email']) ?></li><?php endforeach ?></ul>
        <?php endforeach ?>
        <hr class="my-2">
        <div class="d-flex justify-content-between small"><span>Subtotal</span><span><?= rupiah($b['subtotal']) ?></span></div>
        <div class="d-flex justify-content-between small"><span>Biaya admin</span><span><?= rupiah($b['admin_fee']) ?></span></div>
        <div class="d-flex justify-content-between small"><span>Diskon</span><span>-<?= rupiah($b['discount']) ?></span></div>
        <div class="d-flex justify-content-between fw-bold fs-5 mt-2"><span>Total</span><span><?= rupiah($b['total_amount']) ?></span></div>
        <hr><div class="small text-muted-2">Pemesan: <?= esc($b['customer_name']) ?> · <?= esc($b['customer_email']) ?> · <?= esc($b['customer_phone']) ?><br>Dibuat <?= tgl($b['booking_date'], true, true) ?><?= $b['paid_at'] ? '<br>Lunas ' . tgl($b['paid_at'], true, true) : '' ?></div>
    </div></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
const cd = document.getElementById('countdown');
if (cd) { const end = +cd.dataset.deadline; const tick = () => { const s = Math.max(0, Math.floor((end - Date.now()) / 1000));
    cd.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0'); if (s === 0) { cd.textContent = 'Waktu habis'; return; } setTimeout(tick, 1000); }; tick(); }
</script>
<?= $this->endSection() ?>
