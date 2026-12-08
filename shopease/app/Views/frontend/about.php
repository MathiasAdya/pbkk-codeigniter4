<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="section">
    <div class="container-xl">
        <p class="kicker mono">§ Tentang</p>
        <h1 class="hero__title">Toko kecil,<br><em>niat besar.</em></h1>
        <div class="row g-5 mt-2">
            <div class="col-lg-6"><p class="hero__lead">ShopEase lahir untuk membantu UMKM berjualan online tanpa repot: katalog yang rapi, stok yang tercatat, dan pesanan yang bisa dipantau penjual maupun pembeli.</p></div>
            <div class="col-lg-6">
                <div class="receipt receipt--flat">
                    <div class="receipt__line mono"><span>Didirikan</span><span><?= date('Y') ?></span></div>
                    <div class="receipt__line mono"><span>Kategori</span><span>3 lorong</span></div>
                    <div class="receipt__line mono"><span>Teknologi</span><span>CodeIgniter 4 · MySQL</span></div>
                    <div class="receipt__line mono"><span>Misi</span><span>Belanja tanpa ribet</span></div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
