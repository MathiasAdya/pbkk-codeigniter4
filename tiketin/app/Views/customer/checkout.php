<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<nav class="small mb-2"><a href="<?= site_url('events/' . $event['slug']) ?>"><i class="bi bi-arrow-left"></i> Kembali ke acara</a></nav>
<div class="page-head mb-3"><h1>Checkout</h1><p><?= esc($event['event_name']) ?> · <?= tgl($event['event_date']) ?> · <?= esc($event['venue']) ?></p></div>
<form method="post" action="<?= site_url('customer/bookings') ?>" novalidate>
    <?= csrf_field() ?><input type="hidden" name="event_id" value="<?= $event['id'] ?>">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="tk-card p-4 mb-3"><h2 class="h6 fw-bold"><span class="badge rounded-pill text-bg-primary me-1">1</span> Data pemesan</h2>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="cn">Nama</label><input class="form-control<?= invalid('customer_name') ?>" id="cn" name="customer_name" value="<?= esc(old('customer_name', $me['name'])) ?>"><?= field_error('customer_name') ?></div>
                    <div class="col-md-6"><label class="form-label" for="cp">Nomor HP</label><input class="form-control<?= invalid('customer_phone') ?>" id="cp" name="customer_phone" value="<?= esc(old('customer_phone', $me['phone'])) ?>"><?= field_error('customer_phone') ?></div>
                    <div class="col-12"><label class="form-label" for="ce">Email (e-tiket dikirim ke sini)</label><input class="form-control<?= invalid('customer_email') ?>" id="ce" name="customer_email" value="<?= esc(old('customer_email', $me['email'])) ?>"><?= field_error('customer_email') ?></div>
                </div></div>
            <div class="tk-card p-4"><h2 class="h6 fw-bold"><span class="badge rounded-pill text-bg-primary me-1">2</span> Data peserta <span class="text-muted-2 fw-normal small">(satu e-tiket per peserta)</span></h2>
                <?php $n = 0; foreach ($lines as $l): $t = $l['ticket']; ?>
                    <input type="hidden" name="qty[<?= $t['id'] ?>]" value="<?= $l['quantity'] ?>">
                    <?php for ($i = 0; $i < $l['quantity']; $i++): $n++; $k = "attendees.{$t['id']}.{$i}"; ?>
                        <div class="row g-2 align-items-start py-2 border-bottom">
                            <div class="col-md-3 small pt-2"><b>Peserta #<?= $n ?></b><br><span class="text-muted-2"><?= esc($t['ticket_name']) ?></span></div>
                            <div class="col-md-4"><input class="form-control<?= invalid("$k.name") ?>" name="attendees[<?= $t['id'] ?>][<?= $i ?>][name]" placeholder="Nama sesuai identitas" value="<?= esc(old("attendees.{$t['id']}.{$i}.name", $n === 1 ? $me['name'] : '')) ?>" aria-label="Nama peserta <?= $n ?>"><?= field_error("$k.name") ?></div>
                            <div class="col-md-5"><input class="form-control<?= invalid("$k.email") ?>" name="attendees[<?= $t['id'] ?>][<?= $i ?>][email]" placeholder="email@contoh.com" value="<?= esc(old("attendees.{$t['id']}.{$i}.email", $n === 1 ? $me['email'] : '')) ?>" aria-label="Email peserta <?= $n ?>"><?= field_error("$k.email") ?></div>
                        </div>
                    <?php endfor ?>
                <?php endforeach ?>
            </div>
        </div>
        <div class="col-lg-4"><div class="tk-card p-4 tk-summary"><h2 class="h6 fw-bold"><span class="badge rounded-pill text-bg-primary me-1">3</span> Ringkasan</h2>
            <?php foreach ($lines as $l): ?><div class="d-flex justify-content-between small py-1"><span><?= esc($l['ticket']['ticket_name']) ?> × <?= $l['quantity'] ?></span><span><?= rupiah($l['price'] * $l['quantity']) ?></span></div><?php endforeach ?>
            <hr class="my-2">
            <div class="d-flex justify-content-between small"><span>Subtotal</span><span><?= rupiah($amount['subtotal']) ?></span></div>
            <div class="d-flex justify-content-between small"><span>Biaya admin</span><span><?= rupiah($amount['admin_fee']) ?></span></div>
            <div class="d-flex justify-content-between small"><span>Diskon</span><span>-<?= rupiah($amount['discount']) ?></span></div>
            <div class="d-flex justify-content-between fw-bold fs-5 mt-2" style="color:var(--tk-primary)"><span>Total</span><span><?= rupiah($amount['total_amount']) ?></span></div>
            <div class="alert alert-info small rounded-3 mt-3 mb-3"><i class="bi bi-clock"></i> Tiket ditahan <b><?= (int) $timeout ?> menit</b> setelah booking dibuat. Total dihitung ulang oleh server dari harga di database.</div>
            <button class="btn btn-accent w-100 py-2"><i class="bi bi-lock"></i> Buat Booking</button>
        </div></div>
    </div>
</form>
<?= $this->endSection() ?>
