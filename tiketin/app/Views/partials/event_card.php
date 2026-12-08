<?php $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']; $ts = strtotime($e['event_date']); ?>
<a href="<?= site_url('events/' . $e['slug']) ?>" class="text-decoration-none text-reset">
    <article class="tk-event">
        <div class="position-relative">
            <img class="poster" src="<?= poster_url($e['poster']) ?>" alt="Poster <?= esc($e['event_name']) ?>" loading="lazy">
            <div class="date-chip"><b><?= date('j', $ts) ?></b><small><?= $bulan[(int) date('n', $ts)] ?></small></div>
        </div>
        <div class="body">
            <div class="tk-cat"><?= esc($e['category_name']) ?></div>
            <h3 class="h6 fw-semibold mt-1 mb-1"><?= esc($e['event_name']) ?></h3>
            <div class="small text-muted-2"><i class="bi bi-geo-alt"></i> <?= esc($e['venue']) ?>, <?= esc($e['city']) ?></div>
        </div>
        <div class="stub">
            <div><small class="text-muted-2 d-block" style="font-size:.7rem">Mulai dari</small><span class="tk-price"><?= $e['price_from'] !== null ? rupiah($e['price_from']) : '—' ?></span></div>
            <?= (int) $e['available'] > 0 ? '<span class="small text-success fw-semibold"><i class="bi bi-ticket"></i> ' . (int) $e['available'] . ' tersisa</span>' : status_badge('soldout') ?>
        </div>
    </article>
</a>
