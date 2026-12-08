<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<nav class="small mb-2"><a href="<?= site_url('admin/events') ?>"><i class="bi bi-arrow-left"></i> Daftar acara</a></nav>
<div class="page-head mb-3"><h1>Petugas Check-in</h1><p><?= esc($event['event_name']) ?> — petugas hanya dapat memindai tiket acara yang ditugaskan.</p></div>
<form method="post" class="tk-card p-4" style="max-width:640px"><?= csrf_field() ?>
    <?php foreach ($officers as $o): ?><div class="form-check py-1"><input class="form-check-input" type="checkbox" name="officers[]" value="<?= $o['id'] ?>" id="o<?= $o['id'] ?>" <?= in_array((int) $o['id'], $assigned, true) ? 'checked' : '' ?>>
        <label class="form-check-label" for="o<?= $o['id'] ?>"><?= esc($o['name']) ?> <span class="text-muted-2 small"><?= esc($o['email']) ?></span></label></div><?php endforeach ?>
    <?php if (! $officers): ?><p class="text-muted-2">Belum ada akun Ticket Officer aktif.</p><?php endif ?>
    <button class="btn btn-primary mt-3">Simpan penugasan</button>
</form>
<?= $this->endSection() ?>
