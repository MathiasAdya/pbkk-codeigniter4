<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$query = array_filter($filter, static fn ($v) => $v !== '');
$back  = $query ? '?' . http_build_query($query) : '';
?>
<section class="section">
    <div class="container-xl">
        <div class="section__head">
            <div>
                <p class="kicker mono">§ Dapur · Rak Produk</p>
                <h1 class="section__title">Isi <em>rak.</em></h1>
            </div>
            <a href="<?= base_url('dapur/produk/tambah') ?>" class="btn-ink">+ Tambah produk</a>
        </div>

        <?= view('partials/dapur_nav', ['sub' => $sub]) ?>

        <form method="get" action="<?= base_url('dapur/produk') ?>" class="toolbar mono" role="search">
            <label>Cari nama
                <input type="search" name="q" value="<?= esc($filter['q'], 'attr') ?>" placeholder="mis. jaket">
            </label>
            <label>Kategori
                <select name="kategori">
                    <option value="">Semua</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id_category'] ?>" <?= $filter['kategori'] === (string) $c['id_category'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Stok
                <select name="stok">
                    <option value="">Semua</option>
                    <option value="rendah" <?= $filter['stok'] === 'rendah' ? 'selected' : '' ?>>Rendah (1–<?= \App\Models\ProductModel::LOW_STOCK ?>)</option>
                    <option value="habis" <?= $filter['stok'] === 'habis' ? 'selected' : '' ?>>Habis (0)</option>
                </select>
            </label>
            <button class="btn-ink btn-ink--sm" type="submit">Terapkan</button>
            <?php if ($query): ?><a class="btn-line btn-line--sm" href="<?= base_url('dapur/produk') ?>">Reset</a><?php endif; ?>
        </form>

        <p class="mono section__note mb-3">
            <?= $pager->getTotal() ?> produk ditemukan · halaman <?= $pager->getCurrentPage() ?> dari <?= max($pager->getPageCount(), 1) ?>
            · rak tipis = stok 1–<?= \App\Models\ProductModel::LOW_STOCK ?>
        </p>

        <div class="ledger-wrap">
            <table class="ledger ledger--produk mono">
                <thead><tr><th></th><th>Produk</th><th>Kategori</th><th class="text-end">Harga</th><th>Rak</th><th>Ubah stok</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td>
                            <?php if ($p['cover']): ?>
                                <img class="thumb" src="<?= product_image_url($p['cover']) ?>" alt="<?= esc($p['name'], 'attr') ?>">
                            <?php else: ?>
                                <span class="thumb thumb--none">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="ledger__name"><b><?= esc($p['name']) ?></b><br><small class="opacity-50"><?= esc($p['slug']) ?></small></td>
                        <td><?= esc($p['category_name']) ?></td>
                        <td class="text-end"><?= esc(rupiah($p['price'])) ?></td>
                        <td><b><?= (int) $p['stock'] ?></b> <?= view('partials/rak_tag', ['stock' => $p['stock']]) ?></td>
                        <td>
                            <form action="<?= base_url('dapur/produk/' . $p['id_product'] . '/stok') ?>" method="post" class="quick">
                                <?= csrf_field() ?>
                                <input type="number" name="stock" min="0" value="<?= (int) $p['stock'] ?>" aria-label="Stok <?= esc($p['name'], 'attr') ?>">
                                <button class="ledger__btn" type="submit">Simpan</button>
                            </form>
                        </td>
                        <td><?= $p['status'] === 'tersedia' ? 'Tersedia' : '<span class="opacity-50">Tidak tersedia</span>' ?></td>
                        <td class="text-end">
                            <a class="ledger__btn" href="<?= base_url('dapur/produk/' . $p['id_product'] . '/ubah') ?>">Ubah</a>
                            <form action="<?= base_url('dapur/produk/' . $p['id_product'] . '/hapus') ?>" method="post" class="d-inline"
                                  onsubmit="return confirm('Hapus produk ini beserta semua gambarnya?')">
                                <?= csrf_field() ?>
                                <button class="ledger__btn ledger__btn--danger" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (! $products): ?>
                    <tr><td colspan="8" class="text-center py-4">Tidak ada produk yang cocok dengan filter ini.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?= $pager->links('default', 'halaman') ?>
    </div>
</section>
<?= $this->endSection() ?>
