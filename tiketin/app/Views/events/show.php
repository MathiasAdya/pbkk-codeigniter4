<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $me = current_user(); ?>
<?php if ($event['status'] !== 'published'): ?><div class="alert alert-warning rounded-4">Pratinjau pengelola: acara ini berstatus <b><?= esc($event['status']) ?></b> dan tidak tampil di katalog.</div><?php endif ?>
<div class="row g-4">
    <div class="col-lg-8">
        <img src="<?= poster_url($event['poster']) ?>" class="w-100 rounded-4 border" style="aspect-ratio:16/9;object-fit:cover" alt="Poster <?= esc($event['event_name']) ?>">
        <div class="mt-3"><span class="tk-cat"><?= esc($event['category_name']) ?></span>
            <h1 class="h3 fw-bold mt-1" style="color:var(--tk-primary)"><?= esc($event['event_name']) ?></h1>
            <div class="row g-2 small mt-2">
                <div class="col-md-4"><div class="tk-card p-3 h-100"><i class="bi bi-calendar-event text-primary"></i> <b>Jadwal</b><br><?= tgl($event['event_date']) ?><br><?= jam($event['start_time']) ?>–<?= jam($event['end_time']) ?> WIB</div></div>
                <div class="col-md-4"><div class="tk-card p-3 h-100"><i class="bi bi-geo-alt text-primary"></i> <b>Lokasi</b><br><?= esc($event['venue']) ?><br><span class="text-muted-2"><?= esc($event['address']) ?>, <?= esc($event['city']) ?></span></div></div>
                <div class="col-md-4"><div class="tk-card p-3 h-100"><i class="bi bi-person-badge text-primary"></i> <b>Penyelenggara</b><br><?= esc($event['organizer_name']) ?></div></div>
            </div>
            <h2 class="h6 fw-bold mt-4">Tentang acara</h2>
            <div class="text-body" style="white-space: pre-line"><?= esc($event['description']) ?></div>
        </div>
    </div>
    <div class="col-lg-4">
        <form class="tk-card p-3 tk-summary" method="get" action="<?= site_url('customer/checkout/' . $event['id']) ?>" id="ticketForm">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-ticket-perforated"></i> Pilih Tiket</h2>
            <?php if ($past): ?><div class="alert alert-secondary small">Acara sudah berlangsung.</div><?php endif ?>
            <?php foreach ($tickets as $t): $open = $t['sale_state'] === 'on_sale' && ! $past; ?>
                <div class="tk-ticket-row mb-2<?= $open ? '' : ' disabled' ?>">
                    <div class="d-flex justify-content-between"><div><div class="fw-semibold"><?= esc($t['ticket_name']) ?></div>
                        <?php if ($t['description']): ?><div class="small text-muted-2"><?= esc($t['description']) ?></div><?php endif ?></div>
                        <div class="tk-price text-nowrap"><?= rupiah($t['price']) ?></div></div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <div class="small"><?= $t['sale_state'] === 'on_sale' ? '<span class="text-success"><i class="bi bi-circle-fill" style="font-size:.5rem"></i> Sisa ' . $t['available'] . '</span> · maks. ' . (int) $t['max_per_order'] . '/pesanan' : status_badge($t['sale_state']) ?>
                            <?php if ($t['sale_state'] === 'upcoming'): ?><div class="text-muted-2" style="font-size:.72rem">Dibuka <?= tgl($t['sale_start'], false, true) ?></div><?php endif ?></div>
                        <?php if ($open): ?><input type="number" class="form-control form-control-sm tk-qty text-center" name="qty[<?= $t['id'] ?>]" min="0" max="<?= min((int) $t['max_per_order'], $t['available']) ?>" value="0" data-price="<?= (float) $t['price'] ?>" aria-label="Jumlah <?= esc($t['ticket_name']) ?>"><?php endif ?>
                    </div>
                </div>
            <?php endforeach ?>
            <?php if (! $tickets): ?><p class="small text-muted-2">Kategori tiket belum tersedia.</p><?php endif ?>
            <div class="d-flex justify-content-between mt-3"><span class="text-muted-2">Subtotal</span><b id="subtotal">Rp0</b></div>
            <div class="small text-muted-2 mb-3">Biaya admin dihitung di halaman checkout.</div>
            <?php if (! $me): ?>
                <a href="<?= site_url('login') ?>" class="btn btn-primary w-100">Masuk untuk memesan</a>
            <?php elseif ($me['role'] !== 'customer'): ?>
                <button class="btn btn-secondary w-100" disabled>Hanya akun pelanggan yang dapat memesan</button>
            <?php else: ?>
                <button class="btn btn-accent w-100" id="btnPesan" disabled><i class="bi bi-cart-check"></i> Pesan Sekarang</button>
            <?php endif ?>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
const inputs = document.querySelectorAll('#ticketForm input[type=number]');
const fmt = n => 'Rp' + n.toLocaleString('id-ID');
function hitung() {
    let total = 0, qty = 0;
    inputs.forEach(i => { const q = Math.max(0, Math.min(+i.value || 0, +i.max)); total += q * +i.dataset.price; qty += q; });
    document.getElementById('subtotal').textContent = fmt(total);
    const b = document.getElementById('btnPesan'); if (b) b.disabled = qty === 0;
}
inputs.forEach(i => i.addEventListener('input', hitung)); hitung();
</script>
<?= $this->endSection() ?>
