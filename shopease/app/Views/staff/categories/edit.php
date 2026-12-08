<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>
<section class="section">
    <div class="container-xl">
        <div class="section__head">
            <div>
                <p class="kicker mono">§ Dapur · Lorong Kategori</p>
                <h1 class="section__title">Ubah <em>lorong.</em></h1>
            </div>
            <a href="<?= base_url('dapur/kategori') ?>" class="section__link mono">← Kembali</a>
        </div>
        <?= view('partials/dapur_nav', ['sub' => $sub]) ?>
        <div class="row"><div class="col-lg-6">
            <form action="<?= base_url('dapur/kategori/' . $category['id_category'] . '/ubah') ?>" method="post" class="letter" novalidate>
                <?= csrf_field() ?>
                <p class="label">Slug saat ini: <?= esc($category['slug']) ?></p>
                <label class="mono" for="name">Nama</label>
                <input id="name" name="name" value="<?= esc(old('name', $category['name']), 'attr') ?>" maxlength="100" required>
                <?= view('partials/field_error', ['errors' => $errors, 'field' => 'name']) ?>
                <label class="mono" for="description">Deskripsi</label>
                <textarea id="description" name="description" rows="3"><?= esc(old('description', $category['description'] ?? '')) ?></textarea>
                <?= view('partials/field_error', ['errors' => $errors, 'field' => 'description']) ?>
                <button class="btn-ink mt-4 align-self-start" type="submit">Simpan →</button>
            </form>
        </div></div>
    </div>
</section>
<?= $this->endSection() ?>
