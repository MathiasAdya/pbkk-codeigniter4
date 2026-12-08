<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<div class="page-head d-flex justify-content-between align-items-end mb-3"><div><h1>Riwayat Check-in</h1><p>Semua pindaian (berhasil maupun ditolak) beserta petugas dan waktunya.</p></div>
    <form method="get"><select class="form-select" name="event" onchange="this.form.submit()" aria-label="Pilih acara"><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= (int) $e['id'] === $eventId ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?></select></form></div>
<?php if ($summary): ?><div class="row g-3 mb-3">
    <div class="col-md-4"><div class="tk-stat"><div class="lbl">E-tiket terbit</div><div class="num"><?= (int) $summary['issued'] ?></div></div></div>
    <div class="col-md-4"><div class="tk-stat"><div class="lbl">Sudah hadir</div><div class="num text-success"><?= (int) $summary['used'] ?></div></div></div>
    <div class="col-md-4"><div class="tk-stat"><div class="lbl">Tingkat kehadiran</div><div class="num"><?= $summary['percent'] ?>%</div></div></div></div><?php endif ?>
<div class="tk-card p-0 overflow-hidden"><table class="table mb-0"><thead><tr><th class="ps-4">Waktu</th><th>Kode tiket</th><th>Peserta</th><th>Kategori</th><th>Petugas</th><th>Hasil</th><th class="pe-4">Keterangan</th></tr></thead><tbody>
<?php foreach ($rows as $h): ?><tr><td class="ps-4 small"><?= tgl($h['checkin_time'], false, true) ?></td><td class="mono small"><?= esc($h['ticket_code'] ?? '—') ?></td><td class="small"><?= esc($h['attendee_name'] ?? '—') ?></td><td class="small"><?= esc($h['ticket_name'] ?? '') ?></td><td class="small"><?= esc($h['officer_name']) ?></td><td><?= status_badge($h['status']) ?></td><td class="small text-muted-2 pe-4"><?= esc($h['note'] ?? '') ?></td></tr><?php endforeach ?>
<?php if (! $rows): ?><tr><td colspan="7" class="text-center text-muted-2 py-5">Belum ada pindaian.</td></tr><?php endif ?></tbody></table></div>
<?= $this->endSection() ?>
