<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="section">
    <div class="container-xl">
        <div class="section__head">
            <h1 class="section__title">Katalog <em><?= esc($current ?: 'Semua') ?></em></h1>
            <p class="mono section__note"><?= count($products) ?> produk ditemukan</p>
        </div>
        <div class="chips mono mb-4">
            <a href="<?= base_url('catalog') ?>" class="<?= $current ? '' : 'is-active' ?>">Semua</a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= base_url('catalog?category=' . urlencode($cat['name'])) ?>" class="<?= $current === $cat['name'] ? 'is-active' : '' ?>"><?= esc($cat['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="row g-4">
            <?php foreach ($products as $p): ?>
                <div class="col-sm-6 col-lg-4 col-xl-3"><?= view('partials/product_card', ['p' => $p]) ?></div>
            <?php endforeach; ?>
            <?php if (! $products): ?><p class="mono">Belum ada produk di kategori ini.</p><?php endif; ?>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
