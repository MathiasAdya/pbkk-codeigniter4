<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<div class="page-head mb-3"><h1>Kategori Acara</h1><p>Seminar, konser, pendidikan, festival, komunitas, dan lainnya.</p></div>
<div class="row g-3">
    <div class="col-lg-8"><div class="tk-card p-0 overflow-hidden"><table class="table mb-0"><thead><tr><th class="ps-4">Kategori</th><th>Slug</th><th>Acara terbit</th><th class="pe-4"></th></tr></thead><tbody>
    <?php foreach ($categories as $c): ?><tr><td class="ps-4"><i class="bi <?= esc($c['icon']) ?> text-warning me-2"></i><b class="small"><?= esc($c['category_name']) ?></b><div class="text-muted-2" style="font-size:.75rem"><?= esc($c['description']) ?></div></td>
        <td class="mono small"><?= esc($c['slug']) ?></td><td><?= (int) $c['event_count'] ?></td>
        <td class="pe-4 text-end text-nowrap"><button class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#c<?= $c['id'] ?>"><i class="bi bi-pencil"></i></button>
            <form method="post" action="<?= site_url('admin/categories/' . $c['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus kategori?')"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
        <tr class="collapse" id="c<?= $c['id'] ?>"><td colspan="4" class="bg-light px-4"><form method="post" action="<?= site_url('admin/categories/' . $c['id']) ?>" class="row g-2 py-2"><?= csrf_field() ?><input type="hidden" name="_method" value="PUT">
            <div class="col-md-4"><input class="form-control" name="category_name" value="<?= esc($c['category_name']) ?>"></div><div class="col-md-3"><input class="form-control" name="icon" value="<?= esc($c['icon']) ?>"></div>
            <div class="col-md-3"><input class="form-control" name="description" value="<?= esc($c['description']) ?>"></div><div class="col-md-2"><button class="btn btn-primary w-100">Simpan</button></div></form></td></tr>
    <?php endforeach ?></tbody></table></div></div>
    <div class="col-lg-4"><form method="post" action="<?= site_url('admin/categories') ?>" class="tk-card p-4"><?= csrf_field() ?><h2 class="h6 fw-bold">Tambah kategori</h2>
        <label class="form-label">Nama</label><input class="form-control<?= invalid('category_name') ?>" name="category_name" value="<?= esc(old('category_name')) ?>"><?= field_error('category_name') ?>
        <label class="form-label mt-2">Ikon Bootstrap</label><input class="form-control<?= invalid('icon') ?>" name="icon" value="<?= esc(old('icon', 'bi-ticket-perforated')) ?>"><?= field_error('icon') ?>
        <label class="form-label mt-2">Deskripsi</label><input class="form-control" name="description" value="<?= esc(old('description')) ?>">
        <button class="btn btn-primary w-100 mt-3">Tambah</button></form></div>
</div>
<?= $this->endSection() ?>
