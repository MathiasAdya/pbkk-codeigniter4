<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<!-- HERO -->
<section class="hero">
    <div class="container-xl">
        <div class="row g-5 align-items-end">
            <div class="col-lg-7">
                <p class="kicker mono">Vol. 01 — Koleksi November <?= date('Y') ?></p>
                <h1 class="hero__title">
                    Belanja <span class="hl">tanpa</span><br>
                    ribet, sampai<br>
                    <em>depan pintu.</em>
                </h1>
                <p class="hero__lead">Elektronik, fashion, dan aksesoris pilihan dari penjual lokal. Pilih, masukkan keranjang, bayar — selesai dalam tiga langkah.</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="<?= base_url('catalog') ?>" class="btn-ink">Mulai belanja →</a>
                    <a href="#terlaris" class="btn-line">Lihat yang terlaris</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="receipt">
                    <span class="stamp stamp--big">Promo<br>20%</span>
                    <p class="receipt__head mono">SHOPEASE · STRUK HARI INI</p>
                    <p class="mono receipt__meta"><?= date('d/m/Y') ?> · KASIR: ONLINE</p>
                    <hr class="receipt__cut">
                    <?php foreach ($promos as $i => $promo): ?>
                        <div class="receipt__line mono">
                            <span><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <span><?= esc($promo) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <hr class="receipt__cut">
                    <div class="receipt__line mono receipt__total"><span>TOTAL</span><span>Hemat sampai Rp90.000</span></div>
                    <div class="barcode" aria-hidden="true"></div>
                    <p class="mono receipt__foot">*** TERIMA KASIH SUDAH MAMPIR ***</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PROMO STRIP -->
<div class="strip" aria-label="Daftar promo">
    <div class="strip__track">
        <?php for ($i = 0; $i < 3; $i++): ?>
            <?php foreach ($promos as $promo): ?><span><?= esc($promo) ?></span><b>✺</b><?php endforeach; ?>
        <?php endfor; ?>
    </div>
</div>

<!-- KATEGORI -->
<section class="section">
    <div class="container-xl">
        <div class="section__head">
            <h2 class="section__title">Rak <em>Kategori</em></h2>
            <p class="mono section__note">§ 01 — Pilih lorong belanjamu</p>
        </div>
        <ol class="aisles">
            <?php foreach ($categories as $i => $cat): ?>
                <li>
                    <a href="<?= base_url('catalog?category=' . urlencode($cat['name'])) ?>" class="aisle">
                        <span class="aisle__no mono"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <span class="aisle__name"><?= esc($cat['name']) ?></span>
                        <span class="aisle__tag mono"><?= esc($cat['tagline']) ?></span>
                        <span class="aisle__count mono"><?= esc($cat['total']) ?> produk</span>
                        <span class="aisle__glyph" aria-hidden="true"><?= esc($cat['glyph']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<!-- PRODUK TERBARU -->
<section class="section section--tint">
    <div class="container-xl">
        <div class="section__head">
            <h2 class="section__title">Baru <em>Mendarat</em></h2>
            <a href="<?= base_url('catalog') ?>" class="mono section__link">§ 02 — Semua produk →</a>
        </div>
        <div class="row g-4">
            <?php foreach ($newest as $p): ?>
                <div class="col-sm-6 col-lg-3"><?= view('partials/product_card', ['p' => $p]) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- TERLARIS -->
<section class="section" id="terlaris">
    <div class="container-xl">
        <div class="section__head">
            <h2 class="section__title">Papan <em>Terlaris</em></h2>
            <p class="mono section__note">§ 03 — Diurutkan dari jumlah terjual</p>
        </div>
        <div class="board">
            <?php foreach ($bestSeller as $rank => $p): ?>
                <a href="<?= base_url('catalog?category=' . urlencode($p['category'])) ?>" class="board__row rank-<?= $rank + 1 ?>">
                    <span class="board__rank"><?= $rank + 1 ?></span>
                    <span class="board__glyph tone-<?= esc($p['tone']) ?>" aria-hidden="true"><?= esc($p['glyph']) ?></span>
                    <span class="board__info">
                        <span class="board__name"><?= esc($p['name']) ?></span>
                        <span class="mono small"><?= esc($p['category']) ?> · <?= esc($p['sold']) ?> terjual</span>
                    </span>
                    <span class="board__bar" style="--w: <?= (int) round($p['sold'] / $bestSeller[0]['sold'] * 100) ?>%"><i></i></span>
                    <span class="board__price mono"><?= esc(rupiah($p['price'])) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ALASAN -->
<section class="section section--ink">
    <div class="container-xl">
        <div class="row g-4">
            <div class="col-lg-4"><h2 class="section__title text-paper">Kenapa<br><em>ShopEase?</em></h2></div>
            <div class="col-lg-8">
                <div class="row g-4">
                    <div class="col-md-4 perk"><span class="mono">A.</span><h3>Cari cepat</h3><p>Filter per kategori dan kata kunci, ketemu dalam hitungan detik.</p></div>
                    <div class="col-md-4 perk"><span class="mono">B.</span><h3>Keranjang jelas</h3><p>Subtotal dan total belanja dihitung otomatis sebelum checkout.</p></div>
                    <div class="col-md-4 perk"><span class="mono">C.</span><h3>Pesanan terlacak</h3><p>Status Pending → Diproses → Dikirim → Selesai bisa dicek kapan saja.</p></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="cta">
    <div class="container-xl text-center">
        <p class="mono kicker">Pembeli baru?</p>
        <h2 class="cta__title">Potong <em>10%</em> pakai kode <span class="coupon">EASE10</span></h2>
        <a href="<?= base_url('catalog') ?>" class="btn-ink mt-4">Buka katalog →</a>
    </div>
</section>

<?= $this->endSection() ?>
