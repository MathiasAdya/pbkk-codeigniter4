<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<div class="page-head d-flex justify-content-between align-items-end mb-3"><div><h1>Data Pengguna</h1><p>Kelola akun dan peran (RBAC). Akun nonaktif langsung tidak bisa masuk.</p></div>
    <a class="btn btn-primary" href="<?= site_url('admin/users/new') ?>"><i class="bi bi-person-plus"></i> Tambah pengguna</a></div>
<form class="tk-card p-3 mb-3 row g-2" method="get"><div class="col-md-6"><input class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Cari nama atau email"></div>
    <div class="col-md-4"><select class="form-select" name="role"><option value="">Semua peran</option><?php foreach ($roles as $r): ?><option value="<?= $r['role_name'] ?>" <?= $role === $r['role_name'] ? 'selected' : '' ?>><?= esc($r['label']) ?></option><?php endforeach ?></select></div>
    <div class="col-md-2 d-grid"><button class="btn btn-navy">Filter</button></div></form>
<div class="tk-card p-0 overflow-hidden"><div class="table-responsive"><table class="table mb-0"><thead><tr><th class="ps-4">Nama</th><th>Peran</th><th>HP</th><th>Login terakhir</th><th>Status</th><th class="text-end pe-4">Aksi</th></tr></thead><tbody>
<?php foreach ($users as $u): ?><tr><td class="ps-4"><b class="small"><?= esc($u['name']) ?></b><div class="text-muted-2" style="font-size:.75rem"><?= esc($u['email']) ?></div></td>
    <td><span class="badge rounded-pill text-bg-light border"><?= esc($u['role_label']) ?></span></td><td class="small"><?= esc($u['phone'] ?? '-') ?></td><td class="small"><?= $u['last_login_at'] ? tgl($u['last_login_at'], false, true) : '-' ?></td><td><?= status_badge($u['status']) ?></td>
    <td class="text-end pe-4 text-nowrap"><a class="btn btn-sm btn-light" href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>"><i class="bi bi-pencil"></i></a>
        <?php if ((int) $u['id'] !== current_user()['id']): ?>
        <form method="post" action="<?= site_url('admin/users/' . $u['id'] . '/toggle') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-outline-warning' : 'btn-outline-success' ?>"><?= $u['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
        <form method="post" action="<?= site_url('admin/users/' . $u['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus pengguna ini?')"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
        <?php endif ?></td></tr><?php endforeach ?>
</tbody></table></div></div>
<div class="mt-3"><?= $pager->links('default', 'tiketin') ?></div>
<?= $this->endSection() ?>
