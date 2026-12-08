<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<div class="page-head mb-3"><h1>Log Aktivitas</h1><p>Jejak audit aktivitas penting pengguna dan transaksi (NFR-015).</p></div>
<form class="tk-card p-3 mb-3 d-flex gap-2" method="get"><input class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Cari aktivitas, deskripsi, atau nama"><button class="btn btn-navy">Cari</button></form>
<div class="tk-card p-0 overflow-hidden"><table class="table table-sm mb-0"><thead><tr><th class="ps-4">Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Deskripsi</th><th class="pe-4">IP</th></tr></thead><tbody>
<?php foreach ($logs as $l): ?><tr><td class="ps-4 small text-nowrap"><?= tgl($l['created_at'], false, true) ?></td><td class="small"><?= esc($l['name'] ?? 'Sistem') ?></td><td><span class="badge text-bg-light border mono"><?= esc($l['activity']) ?></span></td><td class="small"><?= esc($l['description']) ?></td><td class="small pe-4 mono"><?= esc($l['ip_address']) ?></td></tr><?php endforeach ?>
</tbody></table></div>
<div class="mt-3"><?= $pager->links('default', 'tiketin') ?></div>
<?= $this->endSection() ?>
