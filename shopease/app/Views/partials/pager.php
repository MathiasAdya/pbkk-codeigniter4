<?php
/** Pager bergaya Riso Pasar: [← Sebelumnya] 1 2 3 [Berikutnya →] */
$pager->setSurroundCount(2);
?>
<nav class="pager mono" aria-label="Halaman produk">
    <?php if ($pager->hasPreviousPage()): ?>
        <a href="<?= $pager->getPreviousPage() ?>" rel="prev">← Sebelumnya</a>
    <?php endif; ?>
    <?php foreach ($pager->links() as $link): ?>
        <a href="<?= $link['uri'] ?>" class="<?= $link['active'] ? 'is-active' : '' ?>"><?= $link['title'] ?></a>
    <?php endforeach; ?>
    <?php if ($pager->hasNextPage()): ?>
        <a href="<?= $pager->getNextPage() ?>" rel="next">Berikutnya →</a>
    <?php endif; ?>
</nav>
