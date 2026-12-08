<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="page-head mb-3"><h1>Pesanan Saya</h1><p>Riwayat pemesanan dan status pembayaran.</p></div>
<div class="tk-card p-0 overflow-hidden"><div class="table-responsive"><table class="table mb-0 align-middle">
    <thead><tr><th class="ps-4">Kode</th><th>Acara</th><th>Tanggal</th><th>Tiket</th><th class="tk-money">Total</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($bookings as $b): ?><tr>
        <td class="ps-4 mono small"><?= esc($b['booking_code']) ?></td><td><?= esc($b['event_name']) ?></td><td class="small"><?= tgl($b['event_date'], false) ?></td>
        <td><?= (int) $b['ticket_qty'] ?></td><td class="tk-money"><?= rupiah($b['total_amount']) ?></td><td><?= status_badge($b['status']) ?></td>
        <td class="text-end pe-4"><a class="btn btn-sm btn-light" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>">Detail</a></td></tr>
    <?php endforeach ?><?php if (! $bookings): ?><tr><td colspan="7" class="text-center text-muted-2 py-5">Belum ada pemesanan.</td></tr><?php endif ?></tbody>
</table></div></div>
<div class="mt-3"><?= $pager->links('default', 'tiketin') ?></div>
<?= $this->endSection() ?>
