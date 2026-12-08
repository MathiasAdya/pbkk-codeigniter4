<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>
<section class="section">
    <div class="container-xl">
        <div class="section__head">
            <div>
                <p class="kicker mono">§ Dapur · Lorong Kategori</p>
                <h1 class="section__title">Tata <em>lorong.</em></h1>
            </div>
            <p class="section__note mono"><?= count($categories) ?> kategori</p>
        </div>

        <?= view('partials/dapur_nav', ['sub' => $sub]) ?>

        <div class="row g-5">
            <div class="col-lg-8">
                <div class="ledger-wrap">
                    <table class="ledger mono">
                        <thead><tr><th>Nama</th><th>Slug</th><th class="text-end">Produk</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($categories as $c): ?>
                            <tr>
                                <td class="ledger__name"><b><?= esc($c['name']) ?></b><br><small class="opacity-50"><?= esc($c['description'] ?? '') ?></small></td>
                                <td><?= esc($c['slug']) ?></td>
                                <td class="text-end"><?= (int) $c['total'] ?></td>
                                <td class="text-end">
                                    <a class="ledger__btn" href="<?= base_url('dapur/kategori/' . $c['id_category'] . '/ubah') ?>">Ubah</a>
                                    <form action="<?= base_url('dapur/kategori/' . $c['id_category'] . '/hapus') ?>" method="post" class="d-inline"
                                          onsubmit="return confirm('Hapus kategori ini?')">
                                        <?= csrf_field() ?>
                                        <button class="ledger__btn ledger__btn--danger" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (! $categories): ?><tr><td colspan="4" class="text-center py-4">Belum ada kategori.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <p class="mono small mt-3">Kategori yang masih punya produk tidak bisa dihapus.</p>
            </div>

            <div class="col-lg-4">
                <form action="<?= base_url('dapur/kategori') ?>" method="post" class="letter" novalidate>
                    <?= csrf_field() ?>
                    <p class="label">Kategori baru</p>
                    <label class="mono" for="name">Nama</label>
                    <input id="name" name="name" value="<?= esc(old('name'), 'attr') ?>" maxlength="100" required>
                    <?= view('partials/field_error', ['errors' => $errors, 'field' => 'name']) ?>
                    <label class="mono" for="description">Deskripsi (opsional)</label>
                    <textarea id="description" name="description" rows="2"><?= esc(old('description')) ?></textarea>
                    <?= view('partials/field_error', ['errors' => $errors, 'field' => 'description']) ?>
                    <button class="btn-ink mt-4 align-self-start" type="submit">Tambah kategori →</button>
                </form>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
