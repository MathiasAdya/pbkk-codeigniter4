<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $me = current_user(); ?>
<section class="section">
    <div class="container-xl">
        <div class="section__head">
            <div>
                <p class="kicker mono">§ Dapur · khusus staf</p>
                <h1 class="section__title">Di balik <em>etalase.</em></h1>
            </div>
            <p class="section__note mono">Masuk sebagai <b><?= esc(role_label($me['role'])) ?></b></p>
        </div>

        <?= view('partials/dapur_nav', ['sub' => $sub]) ?>

        <p class="label">Gudang · ringkasan rak</p>
        <div class="row g-4 mb-5">
            <?php foreach ([
                ['Produk', $rak['produk'], 'ink'], ['Kategori', $rak['kategori'], 'ink'],
                ['Tersedia', $rak['tersedia'], 'mint'], ['Tidak tersedia', $rak['tidak_tersedia'], 'frozen'],
                ['Stok rendah', $rak['stok_rendah'], 'yolk'], ['Habis', $rak['habis'], 'admin'],
            ] as [$lbl, $num, $tone]): ?>
                <div class="col-6 col-lg-2">
                    <div class="tally tally--<?= $tone ?> tally--sm"><span class="mono"><?= $lbl ?></span><b><?= (int) $num ?></b></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-5 mb-5">
            <div class="col-lg-7">
                <div class="receipt receipt--flat mono">
                    <p class="receipt__head">PERLU RESTOCK (STOK ≤ <?= \App\Models\ProductModel::LOW_STOCK ?>)</p>
                    <hr class="receipt__cut">
                    <?php foreach ($restock as $r): ?>
                        <div class="receipt__line">
                            <span><a href="<?= base_url('dapur/produk/' . $r['id_product'] . '/ubah') ?>"><?= esc($r['name']) ?></a> · <?= esc($r['category_name']) ?></span>
                            <span><?= (int) $r['stock'] ?> <?= view('partials/rak_tag', ['stock' => $r['stock']]) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <?php if (! $restock): ?><p class="text-center mb-0">Semua rak aman.</p><?php endif; ?>
                    <hr class="receipt__cut">
                    <p class="receipt__foot"><a href="<?= base_url('dapur/produk?stok=rendah') ?>">Lihat semua stok rendah →</a></p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="duty">
                    <p class="label">Pintasan</p>
                    <p>Tambah barang baru ke rak atau rapikan lorong kategori.</p>
                    <a href="<?= base_url('dapur/produk/tambah') ?>" class="btn-ink">+ Produk baru</a>
                </div>
            </div>
        </div>

        <p class="label">Anggota</p>
        <div class="row g-4">
            <?php foreach (['customer' => 'Pelanggan', 'operator' => 'Operator', 'admin' => 'Admin'] as $role => $label): ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="tally tally--<?= $role ?>"><span class="mono"><?= $label ?></span><b><?= $counts[$role] ?></b></div>
                </div>
            <?php endforeach; ?>
            <div class="col-sm-6 col-lg-3">
                <div class="tally tally--frozen"><span class="mono">Dibekukan</span><b><?= $inactive ?></b></div>
            </div>
        </div>

        <div class="row g-5 mt-2">
            <div class="col-lg-7">
                <div class="receipt receipt--flat mono">
                    <p class="receipt__head">5 ANGGOTA TERBARU</p>
                    <hr class="receipt__cut">
                    <?php foreach ($latest as $u): ?>
                        <div class="receipt__line"><span><?= esc($u['name']) ?> · <?= esc(role_label($u['role'])) ?></span><span><?= esc(date('d/m H:i', strtotime($u['created_at']))) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="duty">
                    <p class="label">Tugas peran Anda</p>
                    <?php if ($me['role'] === 'admin'): ?>
                        <p>Admin memegang kunci semua lorong: kelola akun, bekukan, aktifkan kembali.</p>
                        <a href="<?= base_url('dapur/anggota') ?>" class="btn-ink">Kelola anggota →</a>
                    <?php else: ?>
                        <p>Operator mengurus produk dan stok di Rak. Halaman <span class="mono">/dapur/anggota</span> hanya untuk Admin — coba buka, Anda akan mendapat 403.</p>
                        <a href="<?= base_url('dapur/anggota') ?>" class="btn-line">Coba buka Kelola Anggota</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
