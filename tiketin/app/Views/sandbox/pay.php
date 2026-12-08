<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-sandbox">
    <div class="head d-flex justify-content-between align-items-center"><div><b><i class="bi bi-shield-check"></i> TIKETIN Pay</b> <span class="badge text-bg-light text-success ms-1">SANDBOX</span></div><span class="small opacity-75">Merchant: TIKETIN</span></div>
    <div class="tk-card p-4" style="border-radius:0 0 18px 18px">
        <div class="d-flex justify-content-between small text-muted-2"><span>Ref. <span class="mono"><?= esc($payment['payment_reference']) ?></span></span><span><?= esc($booking['booking_code']) ?></span></div>
        <div class="text-center my-3"><div class="small text-muted-2">Total pembayaran</div><div class="display-6 fw-bold" style="color:var(--tk-primary)"><?= rupiah($payment['amount']) ?></div>
            <div class="small"><?= esc($booking['event_name']) ?></div></div>
        <div class="p-3 rounded-4 text-center" style="background:var(--tk-bg)">
            <div class="small text-muted-2"><?= esc(method_label($payment['payment_method'])) ?></div>
            <?php if ($payment['payment_method'] === 'qris'): ?>
                <img src="<?= (new \App\Services\QRCodeService())->dataUri(substr(hash('sha256', $payment['pay_code']), 0, 32)) ?>" width="170" alt="QRIS sandbox">
            <?php endif ?>
            <div class="mono fs-5 fw-bold mt-1"><?= esc($payment['pay_code']) ?></div>
        </div>
        <p class="small text-muted-2 mt-3 mb-3">Ini gateway simulasi. Pilih hasil transaksi; gateway akan mengirim notifikasi bertanda tangan (HMAC-SHA512) ke <code>/webhooks/payment</code>.</p>
        <form method="post"><?= csrf_field() ?>
            <div class="d-grid gap-2"><button class="btn btn-success py-2" name="result" value="success"><i class="bi bi-check-circle"></i> Simulasikan pembayaran BERHASIL</button>
                <button class="btn btn-outline-danger" name="result" value="failed"><i class="bi bi-x-circle"></i> Simulasikan pembayaran GAGAL</button></div></form>
    </div>
</div>
<?= $this->endSection() ?>
