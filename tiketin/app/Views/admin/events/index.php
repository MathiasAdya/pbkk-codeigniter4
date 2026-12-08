<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<div class="page-head d-flex justify-content-between align-items-end mb-3"><div><h1>Kelola Acara</h1><p>Tambah, ubah, publikasikan, atau arsipkan acara.</p></div>
    <a class="btn btn-primary" href="<?= site_url('admin/events/new') ?>"><i class="bi bi-plus-lg"></i> Tambah acara</a></div>
<form class="tk-card p-3 mb-3 row g-2" method="get">
    <div class="col-md-6"><input class="form-control" name="q" value="<?= esc($filters['q']) ?>" placeholder="Cari nama acara atau kota"></div>
    <div class="col-md-4"><select class="form-select" name="status"><option value="">Semua status</option>
        <?php foreach (['published' => 'Terbit', 'draft' => 'Draf', 'archived' => 'Diarsipkan', 'deleted' => 'Terhapus'] as $k => $v): ?><option value="<?= $k ?>" <?= $filters['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
    <div class="col-md-2 d-grid"><button class="btn btn-navy">Filter</button></div>
</form>
<div class="tk-card p-0 overflow-hidden"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th class="ps-4">Acara</th><th>Jadwal</th><th>Penyelenggara</th><th>Terjual</th><th>Status</th><th class="text-end pe-4">Aksi</th></tr></thead>
    <tbody><?php foreach ($events as $e): ?><tr>
        <td class="ps-4"><div class="d-flex gap-3 align-items-center"><img src="<?= poster_url($e['poster']) ?>" width="64" height="40" class="rounded-2 border" style="object-fit:cover" alt="">
            <div><div class="fw-semibold small"><?= esc($e['event_name']) ?></div><div class="text-muted-2" style="font-size:.75rem"><?= esc($e['category_name']) ?> · <?= esc($e['city']) ?></div></div></div></td>
        <td class="small"><?= tgl($e['event_date']) ?><br><span class="text-muted-2"><?= jam($e['start_time']) ?>–<?= jam($e['end_time']) ?></span></td>
        <td class="small"><?= esc($e['organizer_name']) ?></td>
        <td class="small"><b><?= (int) $e['sold'] ?></b> <span class="text-muted-2">/ sisa <?= (int) $e['available'] ?></span></td>
        <td><?= $e['deleted_at'] ? status_badge('deleted') : status_badge($e['status']) ?></td>
        <td class="text-end pe-4 text-nowrap">
            <?php if ($e['deleted_at']): ?>
                <form method="post" action="<?= site_url('admin/events/' . $e['id'] . '/restore') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-light">Pulihkan</button></form>
            <?php else: ?>
                <a class="btn btn-sm btn-light" href="<?= site_url('admin/events/' . $e['id'] . '/tickets') ?>" title="Kategori tiket"><i class="bi bi-ticket"></i> Tiket</a>
                <a class="btn btn-sm btn-light" href="<?= site_url('admin/events/' . $e['id'] . '/officers') ?>" title="Petugas"><i class="bi bi-person-badge"></i></a>
                <a class="btn btn-sm btn-light" href="<?= site_url('admin/events/' . $e['id'] . '/edit') ?>"><i class="bi bi-pencil"></i></a>
                <form method="post" action="<?= site_url('admin/events/' . $e['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus/arsipkan acara ini?')"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
            <?php endif ?></td></tr>
    <?php endforeach ?><?php if (! $events): ?><tr><td colspan="6" class="text-center text-muted-2 py-5">Belum ada acara.</td></tr><?php endif ?></tbody></table></div></div>
<div class="mt-3"><?= $pager->links('default', 'tiketin') ?></div>
<?= $this->endSection() ?>
