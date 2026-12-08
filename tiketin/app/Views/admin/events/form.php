<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $e = $event ?? []; $v = fn ($k, $d = '') => esc(old($k, $e[$k] ?? $d)); ?>
<div class="page-head mb-3"><h1><?= esc($title) ?></h1><p>Data acara, jadwal, lokasi, poster, dan status publikasi.</p></div>
<form method="post" enctype="multipart/form-data" action="<?= site_url($event ? 'admin/events/' . $e['id'] : 'admin/events') ?>" novalidate>
    <?= csrf_field() ?><?php if ($event): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
    <div class="row g-3">
        <div class="col-lg-8"><div class="tk-card p-4">
            <div class="row g-3">
                <div class="col-12"><label class="form-label" for="en">Nama acara</label><input class="form-control<?= invalid('event_name') ?>" id="en" name="event_name" value="<?= $v('event_name') ?>"><?= field_error('event_name') ?></div>
                <div class="col-md-6"><label class="form-label" for="cat">Kategori</label><select class="form-select<?= invalid('category_id') ?>" id="cat" name="category_id"><option value="">Pilih…</option>
                    <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (string) old('category_id', $e['category_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?></select><?= field_error('category_id') ?></div>
                <?php if (current_user()['role'] === 'super_admin'): ?>
                <div class="col-md-6"><label class="form-label" for="org">Penyelenggara</label><select class="form-select<?= invalid('organizer_id') ?>" id="org" name="organizer_id">
                    <?php foreach ($organizers as $o): ?><option value="<?= $o['id'] ?>" <?= (string) old('organizer_id', $e['organizer_id'] ?? current_user()['id']) === (string) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?> (<?= esc($o['role_label']) ?>)</option><?php endforeach ?></select><?= field_error('organizer_id') ?></div>
                <?php endif ?>
                <div class="col-12"><label class="form-label" for="desc">Deskripsi</label><textarea class="form-control<?= invalid('description') ?>" id="desc" name="description" rows="6"><?= $v('description') ?></textarea><?= field_error('description') ?></div>
                <div class="col-md-4"><label class="form-label" for="dt">Tanggal</label><input type="date" class="form-control<?= invalid('event_date') ?>" id="dt" name="event_date" value="<?= $v('event_date') ?>"><?= field_error('event_date') ?></div>
                <div class="col-md-4"><label class="form-label" for="st">Jam mulai</label><input type="time" class="form-control<?= invalid('start_time') ?>" id="st" name="start_time" value="<?= esc(substr(old('start_time', $e['start_time'] ?? ''), 0, 5)) ?>"><?= field_error('start_time') ?></div>
                <div class="col-md-4"><label class="form-label" for="et">Jam selesai</label><input type="time" class="form-control<?= invalid('end_time') ?>" id="et" name="end_time" value="<?= esc(substr(old('end_time', $e['end_time'] ?? ''), 0, 5)) ?>"><?= field_error('end_time') ?></div>
                <div class="col-md-6"><label class="form-label" for="vn">Tempat (venue)</label><input class="form-control<?= invalid('venue') ?>" id="vn" name="venue" value="<?= $v('venue') ?>"><?= field_error('venue') ?></div>
                <div class="col-md-6"><label class="form-label" for="ct">Kota</label><input class="form-control<?= invalid('city') ?>" id="ct" name="city" value="<?= $v('city') ?>"><?= field_error('city') ?></div>
                <div class="col-12"><label class="form-label" for="ad">Alamat lengkap</label><input class="form-control<?= invalid('address') ?>" id="ad" name="address" value="<?= $v('address') ?>"><?= field_error('address') ?></div>
            </div></div></div>
        <div class="col-lg-4">
            <div class="tk-card p-4 mb-3"><label class="form-label">Poster</label>
                <img id="pv" src="<?= poster_url($e['poster'] ?? null) ?>" class="w-100 rounded-3 border mb-2" style="aspect-ratio:16/9;object-fit:cover" alt="Pratinjau poster">
                <input type="file" class="form-control<?= invalid('poster') ?>" name="poster" id="poster" accept="image/jpeg,image/png,image/webp"><div class="form-text">JPG/PNG/WEBP, maks. 2 MB. Nama file diacak oleh server.</div><?= field_error('poster') ?></div>
            <div class="tk-card p-4"><label class="form-label" for="status">Status publikasi</label><select class="form-select" id="status" name="status">
                <?php foreach (['draft' => 'Draf (belum tampil)', 'published' => 'Terbit (tampil di katalog)', 'archived' => 'Diarsipkan'] as $k => $lbl): ?><option value="<?= $k ?>" <?= old('status', $e['status'] ?? 'draft') === $k ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach ?></select>
                <button class="btn btn-primary w-100 mt-3"><i class="bi bi-save"></i> Simpan acara</button>
                <a href="<?= site_url('admin/events') ?>" class="btn btn-light w-100 mt-2">Batal</a></div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>document.getElementById('poster').addEventListener('change', e => { const f = e.target.files[0]; if (f) document.getElementById('pv').src = URL.createObjectURL(f); });</script>
<?= $this->endSection() ?>
