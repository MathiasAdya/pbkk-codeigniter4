<?= $this->extend('layouts/public') ?>
<?= $this->section('hero') ?>
<section class="tk-hero">
    <div class="tk-stub-deco"></div>
    <div class="container position-relative">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge rounded-pill text-bg-warning mb-3"><i class="bi bi-lightning-charge-fill"></i> E-tiket terbit otomatis setelah bayar</span>
                <h1>Konser, seminar, sampai festival —<br><em>semua tiketnya</em> di satu tempat.</h1>
                <p class="lead mt-3 mb-4">Cari acara, pilih kategori tiket, bayar, lalu tunjukkan QR e-tiket di pintu masuk. Tanpa antre, tanpa tiket kertas.</p>
                <form class="tk-search row g-2" action="<?= site_url('events') ?>" method="get" role="search">
                    <div class="col-md-6"><input class="form-control" name="q" placeholder="Cari nama acara atau kota…" aria-label="Cari acara"></div>
                    <div class="col-md-4"><select class="form-select" name="category" aria-label="Kategori"><option value="">Semua kategori</option>
                        <?php foreach ($categories as $c): ?><option value="<?= esc($c['slug']) ?>"><?= esc($c['category_name']) ?></option><?php endforeach ?></select></div>
                    <div class="col-md-2 d-grid"><button class="btn btn-accent"><i class="bi bi-search"></i> Cari</button></div>
                </form>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <?php if ($popular): $p = $popular[0]; ?>
                <div class="tk-eticket shadow-lg" style="transform: rotate(3deg)">
                    <div class="main">
                        <div class="label">Paling laris minggu ini</div>
                        <div class="fs-5 fw-bold mt-1"><?= esc($p['event_name']) ?></div>
                        <div class="small mt-2 opacity-75"><i class="bi bi-calendar-event"></i> <?= tgl($p['event_date']) ?> · <?= jam($p['start_time']) ?> WIB</div>
                        <div class="small opacity-75"><i class="bi bi-geo-alt"></i> <?= esc($p['venue']) ?></div>
                        <div class="mt-3"><span class="badge text-bg-warning"><?= (int) $p['sold'] ?> tiket terjual</span></div>
                    </div>
                    <div class="side d-flex flex-column justify-content-center"><div class="text-muted small">mulai</div><div class="tk-price fs-5"><?= rupiah($p['price_from']) ?></div>
                        <a href="<?= site_url('events/' . $p['slug']) ?>" class="btn btn-sm btn-navy mt-2">Lihat</a></div>
                </div>
                <?php endif ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="mt-n2">
    <h2 class="h5 tk-section-title mb-3">Kategori</h2>
    <div class="row g-2 g-md-3">
        <?php foreach ($categories as $c): ?>
            <div class="col-6 col-md-4 col-lg"><a class="tk-catpill" href="<?= site_url('events?category=' . $c['slug']) ?>"><i class="bi <?= esc($c['icon']) ?>"></i>
                <span><span class="fw-semibold d-block small"><?= esc($c['category_name']) ?></span><span class="text-muted-2" style="font-size:.75rem"><?= (int) $c['event_count'] ?> acara</span></span></a></div>
        <?php endforeach ?>
    </div>
</section>
<section class="mt-5">
    <div class="d-flex justify-content-between align-items-end mb-3"><h2 class="h5 tk-section-title m-0"><i class="bi bi-fire text-warning"></i> Acara Populer</h2>
        <a href="<?= site_url('events?sort=popular') ?>" class="small">Lihat semua</a></div>
    <div class="row g-3"><?php foreach ($popular as $e): ?><div class="col-sm-6 col-lg-3"><?= view('partials/event_card', ['e' => $e]) ?></div><?php endforeach ?></div>
</section>
<section class="mt-5">
    <div class="d-flex justify-content-between align-items-end mb-3"><h2 class="h5 tk-section-title m-0"><i class="bi bi-stars text-primary"></i> Acara Terbaru</h2>
        <a href="<?= site_url('events') ?>" class="small">Jelajahi</a></div>
    <div class="row g-3"><?php foreach ($latest as $e): ?><div class="col-sm-6 col-lg-4"><?= view('partials/event_card', ['e' => $e]) ?></div><?php endforeach ?></div>
</section>
<?= $this->endSection() ?>
