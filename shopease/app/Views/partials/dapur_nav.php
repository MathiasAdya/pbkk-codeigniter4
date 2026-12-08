<?php /** Sub-navigasi Dapur. $sub = ringkasan|produk|kategori|anggota */ $sub = $sub ?? ''; ?>
<div class="chips mono dapur-nav mb-4">
    <a href="<?= base_url('dapur') ?>" class="<?= $sub === 'ringkasan' ? 'is-active' : '' ?>">Ringkasan</a>
    <a href="<?= base_url('dapur/produk') ?>" class="<?= $sub === 'produk' ? 'is-active' : '' ?>">Rak Produk</a>
    <a href="<?= base_url('dapur/kategori') ?>" class="<?= $sub === 'kategori' ? 'is-active' : '' ?>">Lorong Kategori</a>
    <?php if ((current_user()['role'] ?? '') === 'admin'): ?>
        <a href="<?= base_url('dapur/anggota') ?>" class="<?= $sub === 'anggota' ? 'is-active' : '' ?>">Anggota</a>
    <?php endif; ?>
</div>
