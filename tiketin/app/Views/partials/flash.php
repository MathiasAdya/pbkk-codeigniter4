<?php foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $key => $cls): ?>
    <?php if ($msg = session()->getFlashdata($key)): ?>
        <div class="alert alert-<?= $cls ?> alert-dismissible fade show rounded-4 d-flex gap-2 align-items-start" role="alert">
            <i class="bi <?= $cls === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
            <div><?= esc($msg) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif ?>
<?php endforeach ?>
<?php if (($errs = session()->getFlashdata('errors')) && count($errs) > 2): ?>
    <div class="alert alert-danger rounded-4"><b>Periksa kembali isian berikut:</b>
        <ul class="mb-0 mt-1"><?php foreach ($errs as $e): ?><li><?= esc($e) ?></li><?php endforeach ?></ul></div>
<?php endif ?>
