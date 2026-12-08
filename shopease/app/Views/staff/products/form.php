<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$errors = session('errors') ?? [];
$edit   = $product !== null;
$val    = static fn (string $k, $default = '') => old($k, $edit ? ($product[$k] ?? $default) : $default);
$action = $edit ? base_url('dapur/produk/' . $product['id_product'] . '/ubah') : base_url('dapur/produk');
$room   = $maxImages - count($gallery);
?>
<section class="section">
    <div class="container-xl">
        <div class="section__head">
            <div>
                <p class="kicker mono">§ Dapur · Rak Produk</p>
                <h1 class="section__title"><?= $edit ? 'Ubah' : 'Tambah' ?> <em>produk.</em></h1>
            </div>
            <a href="<?= base_url('dapur/produk') ?>" class="section__link mono">← Kembali ke rak</a>
        </div>

        <?= view('partials/dapur_nav', ['sub' => $sub]) ?>

        <div class="row g-5">
            <div class="col-lg-7">
                <form action="<?= $action ?>" method="post" enctype="multipart/form-data" class="letter" novalidate id="form-produk">
                    <?= csrf_field() ?>
                    <p class="label">Formulir produk</p>

                    <label class="mono" for="name">Nama produk</label>
                    <input id="name" name="name" value="<?= esc($val('name'), 'attr') ?>" maxlength="150" required>
                    <?= view('partials/field_error', ['errors' => $errors, 'field' => 'name']) ?>

                    <label class="mono" for="id_category">Kategori</label>
                    <select id="id_category" name="id_category" required>
                        <option value="">— pilih kategori —</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id_category'] ?>" <?= (string) $val('id_category') === (string) $c['id_category'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= view('partials/field_error', ['errors' => $errors, 'field' => 'id_category']) ?>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="mono" for="price">Harga (Rp)</label>
                            <input id="price" name="price" inputmode="decimal" value="<?= esc($edit && ! old('price') ? (string) (int) $product['price'] : old('price', ''), 'attr') ?>" required>
                            <?= view('partials/field_error', ['errors' => $errors, 'field' => 'price']) ?>
                        </div>
                        <div class="col-sm-6">
                            <label class="mono" for="stock">Stok di rak</label>
                            <input id="stock" name="stock" inputmode="numeric" value="<?= esc((string) $val('stock', '0'), 'attr') ?>" required>
                            <?= view('partials/field_error', ['errors' => $errors, 'field' => 'stock']) ?>
                        </div>
                    </div>

                    <label class="mono" for="status">Status</label>
                    <select id="status" name="status">
                        <option value="tersedia" <?= $val('status', 'tersedia') === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                        <option value="tidak_tersedia" <?= $val('status', 'tersedia') === 'tidak_tersedia' ? 'selected' : '' ?>>Tidak tersedia</option>
                    </select>
                    <?= view('partials/field_error', ['errors' => $errors, 'field' => 'status']) ?>

                    <label class="mono" for="description">Deskripsi</label>
                    <textarea id="description" name="description" rows="3"><?= esc((string) $val('description')) ?></textarea>
                    <?= view('partials/field_error', ['errors' => $errors, 'field' => 'description']) ?>

                    <label class="mono" for="images"><?= $edit ? 'Tambah gambar' : 'Gambar' ?> (maks. <?= $room ?> lagi · JPG/PNG/WEBP · ≤ 2 MB)</label>
                    <input id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple
                           data-max="<?= $room ?>" data-max-bytes="<?= 2 * 1024 * 1024 ?>" class="filepick">
                    <?= view('partials/field_error', ['errors' => $errors, 'field' => 'images']) ?>
                    <p class="warn mono" id="warn" hidden></p>
                    <div class="preview" id="preview" aria-live="polite"></div>

                    <button class="btn-ink mt-4 align-self-start" type="submit"><?= $edit ? 'Simpan perubahan' : 'Simpan ke rak' ?> →</button>
                </form>
            </div>

            <div class="col-lg-5">
                <?php if ($edit): ?>
                    <p class="label">Galeri (<?= count($gallery) ?>/<?= $maxImages ?>)</p>
                    <?php if (! $gallery): ?>
                        <p class="mono small">Belum ada gambar. Pilih berkas di formulir lalu simpan.</p>
                    <?php endif; ?>
                    <div class="gallery">
                        <?php foreach ($gallery as $g): ?>
                            <figure class="gallery__item <?= $g['is_primary'] ? 'is-primary' : '' ?>">
                                <img src="<?= product_image_url($g['image']) ?>" alt="Gambar <?= esc($product['name'], 'attr') ?>">
                                <?php if ($g['is_primary']): ?><span class="stamp">Utama</span><?php endif; ?>
                                <figcaption class="mono">
                                    <?php if (! $g['is_primary']): ?>
                                        <form action="<?= base_url('dapur/produk/' . $product['id_product'] . '/gambar/' . $g['id_image'] . '/utama') ?>" method="post">
                                            <?= csrf_field() ?><button class="ledger__btn" type="submit">Jadikan utama</button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="<?= base_url('dapur/produk/' . $product['id_product'] . '/gambar/' . $g['id_image'] . '/hapus') ?>" method="post"
                                          onsubmit="return confirm('Hapus gambar ini?')">
                                        <?= csrf_field() ?><button class="ledger__btn ledger__btn--danger" type="submit">Hapus</button>
                                    </form>
                                </figcaption>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                    <div class="receipt receipt--flat mono mt-4">
                        <p class="receipt__head">ARSIP PRODUK</p>
                        <hr class="receipt__cut">
                        <div class="receipt__line"><span>Slug</span><span><?= esc($product['slug']) ?></span></div>
                        <div class="receipt__line"><span>Dibuat</span><span><?= esc($product['created_at']) ?></span></div>
                        <div class="receipt__line"><span>Diubah</span><span><?= esc($product['updated_at']) ?></span></div>
                    </div>
                <?php else: ?>
                    <div class="duty">
                        <p class="label">Catatan</p>
                        <p>Gambar pertama otomatis jadi <b>gambar utama</b>. Slug dibuat dari nama + nomor produk, jadi tidak pernah bentrok.</p>
                        <p class="mono small mb-0">Pilih berkas untuk melihat pratinjau sebelum dikirim.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
// Pratinjau gambar + peringatan ukuran/jumlah sebelum dikirim (validasi sebenarnya tetap di server).
(function () {
    const input = document.getElementById('images'), box = document.getElementById('preview'), warn = document.getElementById('warn');
    if (!input) return;
    input.addEventListener('change', function () {
        box.innerHTML = ''; warn.hidden = true; warn.textContent = '';
        const files = Array.from(input.files), msgs = [];
        const max = parseInt(input.dataset.max, 10), limit = parseInt(input.dataset.maxBytes, 10);
        if (files.length > max) msgs.push('Terlalu banyak: dipilih ' + files.length + ' berkas, slot tersisa ' + max + '.');
        files.forEach(function (f) {
            const fig = document.createElement('figure'); fig.className = 'preview__item';
            const kb = (f.size / 1024).toFixed(0) + ' KB';
            const big = f.size > limit;
            if (big) msgs.push(f.name + ' berukuran ' + (f.size / 1048576).toFixed(1) + ' MB (maks. 2 MB).');
            if (f.type.indexOf('image/') === 0) {
                const img = document.createElement('img'); img.src = URL.createObjectURL(f); img.alt = f.name; fig.appendChild(img);
            }
            const cap = document.createElement('figcaption'); cap.className = 'mono' + (big ? ' is-big' : '');
            cap.textContent = f.name + ' · ' + kb + (big ? ' ⚠' : ''); fig.appendChild(cap);
            box.appendChild(fig);
        });
        if (msgs.length) { warn.hidden = false; warn.textContent = '⚠ ' + msgs.join(' '); }
    });
})();
</script>
<?= $this->endSection() ?>
