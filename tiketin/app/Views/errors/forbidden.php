<!doctype html>
<html lang="id"><head><?= view('partials/head', ['title' => 'Akses ditolak']) ?></head>
<body class="d-grid" style="min-height:100vh;place-items:center">
<div class="tk-card p-5 text-center" style="max-width:480px">
    <div class="display-3 fw-bold" style="color:var(--tk-accent)">403</div>
    <h1 class="h4 fw-bold" style="color:var(--tk-primary)">Akses ditolak</h1>
    <p class="text-muted-2"><?= esc($message ?? 'Peran akunmu tidak memiliki izin untuk membuka halaman ini.') ?></p>
    <?php if ($u = current_user()): ?><p class="small">Masuk sebagai <b><?= esc($u['name']) ?></b> (<?= esc($u['role_label']) ?>)</p><?php endif ?>
    <a class="btn btn-primary" href="<?= current_user() ? home_for(current_user()['role']) : site_url('/') ?>">Kembali ke halamanku</a>
</div></body></html>
