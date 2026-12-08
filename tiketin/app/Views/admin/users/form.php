<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $a = $account ?? []; ?>
<div class="page-head mb-3"><h1><?= esc($title) ?></h1></div>
<form method="post" action="<?= site_url($account ? 'admin/users/' . $a['id'] : 'admin/users') ?>" class="tk-card p-4" style="max-width:720px" novalidate>
    <?= csrf_field() ?><?php if ($account): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="n">Nama</label><input class="form-control<?= invalid('name') ?>" id="n" name="name" value="<?= esc(old('name', $a['name'] ?? '')) ?>"><?= field_error('name') ?></div>
        <div class="col-md-6"><label class="form-label" for="e">Email</label><input class="form-control<?= invalid('email') ?>" id="e" name="email" value="<?= esc(old('email', $a['email'] ?? '')) ?>"><?= field_error('email') ?></div>
        <div class="col-md-6"><label class="form-label" for="p">Nomor HP</label><input class="form-control<?= invalid('phone') ?>" id="p" name="phone" value="<?= esc(old('phone', $a['phone'] ?? '')) ?>"><?= field_error('phone') ?></div>
        <div class="col-md-3"><label class="form-label" for="r">Peran</label><select class="form-select" id="r" name="role_id"><?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= (string) old('role_id', $a['role_id'] ?? '') === (string) $r['id'] ? 'selected' : '' ?>><?= esc($r['label']) ?></option><?php endforeach ?></select></div>
        <div class="col-md-3"><label class="form-label" for="s">Status</label><select class="form-select" id="s" name="status"><?php foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif'] as $k => $v): ?><option value="<?= $k ?>" <?= old('status', $a['status'] ?? 'active') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
        <div class="col-md-6"><label class="form-label" for="pw">Kata sandi <?= $account ? '<span class="text-muted-2">(kosongkan jika tidak diganti)</span>' : '' ?></label><input type="password" class="form-control<?= invalid('password') ?>" id="pw" name="password" autocomplete="new-password"><?= field_error('password') ?></div>
    </div>
    <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">Simpan</button><a class="btn btn-light" href="<?= site_url('admin/users') ?>">Batal</a></div>
</form>
<?= $this->endSection() ?>
