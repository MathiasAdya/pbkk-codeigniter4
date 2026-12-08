<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="page-head mb-3"><h1>Jelajahi Acara</h1><p>Temukan acara berdasarkan nama, lokasi, kategori, atau tanggal.</p></div>
<form class="tk-card p-3 mb-4" method="get">
    <div class="row g-2 align-items-end">
        <div class="col-lg-4"><label class="form-label">Kata kunci</label><input class="form-control" name="q" value="<?= esc($filters['q']) ?>" placeholder="Nama acara, venue, atau kota"></div>
        <div class="col-6 col-lg-2"><label class="form-label">Kategori</label><select class="form-select" name="category"><option value="">Semua</option>
            <?php foreach ($categories as $c): ?><option value="<?= esc($c['slug']) ?>" <?= $filters['category'] === $c['slug'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?></select></div>
        <div class="col-6 col-lg-2"><label class="form-label">Dari tanggal</label><input type="date" class="form-control" name="from" value="<?= esc($filters['from']) ?>"></div>
        <div class="col-6 col-lg-2"><label class="form-label">Sampai</label><input type="date" class="form-control" name="to" value="<?= esc($filters['to']) ?>"></div>
        <div class="col-6 col-lg-2"><label class="form-label">Urutkan</label><select class="form-select" name="sort">
            <?php foreach (['' => 'Tanggal terdekat', 'popular' => 'Terpopuler', 'cheap' => 'Harga termurah'] as $k => $v): ?><option value="<?= $k ?>" <?= $filters['sort'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
        <div class="col-12 d-flex gap-2 justify-content-end"><a href="<?= site_url('events') ?>" class="btn btn-light">Reset</a><button class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button></div>
    </div>
</form>
<?php if (! $events): ?>
    <div class="tk-card p-5 text-center text-muted-2"><i class="bi bi-calendar-x fs-1"></i><p class="mt-2 mb-0">Tidak ada acara yang cocok dengan pencarianmu.</p></div>
<?php else: ?>
    <p class="small text-muted-2"><?= $pager->getTotal() ?> acara ditemukan</p>
    <div class="row g-3"><?php foreach ($events as $e): ?><div class="col-sm-6 col-lg-4"><?= view('partials/event_card', ['e' => $e]) ?></div><?php endforeach ?></div>
    <div class="mt-4 d-flex justify-content-center"><?= $pager->links('default', 'tiketin') ?></div>
<?php endif ?>
<?= $this->endSection() ?>
