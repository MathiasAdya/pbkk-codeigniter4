<?php /** @var array $p */ ?>
<article class="ticket tone-<?= esc($p['tone']) ?>">
    <div class="ticket__art">
        <?php if (! empty($p['image'])): ?>
            <img class="ticket__img" src="<?= product_image_url($p['image']) ?>" alt="<?= esc($p['name'], 'attr') ?>" loading="lazy">
        <?php else: ?>
            <span class="ticket__glyph" aria-hidden="true"><?= esc($p['glyph']) ?></span>
        <?php endif; ?>
        <span class="ticket__no mono">No.<?= str_pad((string) $p['id'], 3, '0', STR_PAD_LEFT) ?></span>
        <?php if ($p['stock'] === 0): ?>
            <span class="stamp stamp--out">Habis</span>
        <?php elseif ($p['stock'] <= 10): ?>
            <span class="stamp">Sisa <?= esc($p['stock']) ?></span>
        <?php endif; ?>
    </div>
    <div class="ticket__body">
        <p class="mono ticket__cat"><?= esc($p['category']) ?></p>
        <h3 class="ticket__name"><?= esc($p['name']) ?></h3>
        <div class="ticket__row mono">
            <span>Harga</span><span class="dots"></span><strong><?= esc(rupiah($p['price'])) ?></strong>
        </div>
        <div class="ticket__row mono">
            <?php if (isset($p['sold'])): ?>
                <span>Terjual</span><span class="dots"></span><span><?= esc($p['sold']) ?> pcs</span>
            <?php else: ?>
                <span>Rak</span><span class="dots"></span><span><?= esc($p['stock']) ?> pcs</span>
            <?php endif; ?>
        </div>
        <a href="<?= base_url('catalog?category=' . urlencode($p['category'])) ?>" class="ticket__btn<?= $p['stock'] === 0 ? ' is-disabled' : '' ?>">
            <?= $p['stock'] === 0 ? 'Stok habis' : 'Lihat produk →' ?>
        </a>
    </div>
</article>
