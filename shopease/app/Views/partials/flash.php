<?php
/** Pesan flash satu kali tampil: success, error, notice (diset controller/filter). */
$flash = array_filter([
    'success' => session()->getFlashdata('success'),
    'error'   => session()->getFlashdata('error'),
    'notice'  => session()->getFlashdata('notice'),
]);
?>
<?php if ($flash): ?>
    <div class="container-xl pt-4">
        <?php foreach ($flash as $type => $message): ?>
            <p class="slip slip--<?= $type ?> mono" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
                <b><?= ['success' => '✓ BERHASIL', 'error' => '✕ GAGAL', 'notice' => '! CATATAN'][$type] ?></b>
                <?= esc($message) ?>
            </p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
