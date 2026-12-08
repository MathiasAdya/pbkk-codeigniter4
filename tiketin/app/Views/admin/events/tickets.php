<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $editing = session('editing'); $dt = fn ($s) => $s ? date('Y-m-d\TH:i', strtotime($s)) : ''; ?>
<nav class="small mb-2"><a href="<?= site_url('admin/events') ?>"><i class="bi bi-arrow-left"></i> Daftar acara</a></nav>
<div class="page-head d-flex justify-content-between align-items-end mb-3"><div><h1>Kategori Tiket</h1><p><?= esc($event['event_name']) ?> · <?= tgl($event['event_date']) ?> · <?= status_badge($event['status']) ?></p></div>
    <a class="btn btn-light" href="<?= site_url('events/' . $event['slug']) ?>" target="_blank"><i class="bi bi-eye"></i> Lihat halaman publik</a></div>
<div class="tk-card p-0 overflow-hidden mb-4"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th class="ps-4">Tiket</th><th class="tk-money">Harga</th><th>Kuota</th><th>Ditahan</th><th>Terjual</th><th>Sisa</th><th>Periode jual</th><th>Status</th><th class="pe-4"></th></tr></thead>
    <tbody><?php foreach ($tickets as $t): ?><tr>
        <td class="ps-4"><b class="small"><?= esc($t['ticket_name']) ?></b><div class="text-muted-2" style="font-size:.75rem">maks. <?= (int) $t['max_per_order'] ?>/pesanan</div></td>
        <td class="tk-money small"><?= rupiah($t['price']) ?></td><td><?= (int) $t['quota'] ?></td><td><?= (int) $t['reserved_qty'] ?></td><td><?= (int) $t['sold_qty'] ?></td><td><b><?= $t['available'] ?></b></td>
        <td class="small"><?= tgl($t['sale_start'], false, true) ?><br><?= tgl($t['sale_end'], false, true) ?></td><td><?= status_badge($t['sale_state']) ?></td>
        <td class="pe-4 text-nowrap"><button class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#edit<?= $t['id'] ?>"><i class="bi bi-pencil"></i></button>
            <form method="post" action="<?= site_url('admin/tickets/' . $t['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus kategori tiket ini?')"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
        <tr class="collapse<?= (int) $editing === (int) $t['id'] ? ' show' : '' ?>" id="edit<?= $t['id'] ?>"><td colspan="9" class="bg-light px-4">
            <?= view('admin/events/_ticket_form', ['action' => site_url('admin/tickets/' . $t['id']), 'put' => true, 't' => $t, 'dt' => $dt, 'useOld' => (int) $editing === (int) $t['id']]) ?></td></tr>
    <?php endforeach ?><?php if (! $tickets): ?><tr><td colspan="9" class="text-center text-muted-2 py-4">Belum ada kategori tiket. Tambahkan minimal satu agar acara bisa dipesan.</td></tr><?php endif ?></tbody></table></div></div>
<div class="tk-card p-4"><h2 class="h6 fw-bold">Tambah kategori tiket</h2><p class="small text-muted-2">Contoh: Early Bird, Regular, VIP. Penjualan otomatis berhenti saat kuota habis atau periode berakhir.</p>
    <?= view('admin/events/_ticket_form', ['action' => site_url('admin/events/' . $event['id'] . '/tickets'), 'put' => false, 't' => [], 'dt' => $dt, 'useOld' => ! $editing]) ?></div>
<?= $this->endSection() ?>
