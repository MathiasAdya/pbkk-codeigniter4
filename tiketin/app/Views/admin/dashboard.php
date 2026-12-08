<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $isAdmin = current_user()['role'] === 'super_admin'; ?>
<div class="page-head d-flex justify-content-between align-items-end mb-4"><div><h1>Dashboard <?= $isAdmin ? 'Super Admin' : 'Organizer' ?></h1>
    <p><?= $isAdmin ? 'Ringkasan seluruh acara dan transaksi TIKETIN.' : 'Ringkasan acara yang kamu kelola.' ?></p></div>
    <a class="btn btn-primary" href="<?= site_url('admin/events/new') ?>"><i class="bi bi-plus-lg"></i> Acara baru</a></div>
<div class="row g-3 mb-4">
<?php foreach ([['Acara', $stats['events'], $stats['published'] . ' terbit', 'bi-calendar-event', '#dbeafe', '#2563EB'],
               ['Tiket terjual', number_format($stats['sold'], 0, ',', '.'), number_format($stats['available'], 0, ',', '.') . ' masih tersedia', 'bi-ticket-perforated', '#fef3c7', '#b45309'],
               ['Pemesanan', $stats['bookings'], $stats['pending'] . ' menunggu bayar', 'bi-receipt', '#ede9fe', '#7c3aed'],
               ['Pendapatan', rupiah($stats['revenue']), $stats['to_verify'] . ' transfer perlu verifikasi', 'bi-cash-stack', '#dcfce7', '#16a34a'],
               ['Peserta hadir', $stats['checked_in'] . ' / ' . $stats['issued'], ($stats['issued'] ? round(100 * $stats['checked_in'] / $stats['issued']) : 0) . '% e-tiket sudah check-in', 'bi-person-check', '#e0f2fe', '#0369a1']] as [$l, $n, $s, $i, $bg, $fg]): ?>
    <div class="col-sm-6 col-xl"><div class="tk-stat"><div class="d-flex justify-content-between"><div class="lbl"><?= $l ?></div><div class="ico" style="background:<?= $bg ?>;color:<?= $fg ?>"><i class="bi <?= $i ?>"></i></div></div>
        <div class="num"><?= $n ?></div><div class="small text-muted-2"><?= $s ?></div></div></div>
<?php endforeach ?>
</div>
<div class="row g-3">
    <div class="col-xl-8"><div class="tk-card p-4 h-100"><div class="d-flex justify-content-between"><h2 class="h6 fw-bold">Penjualan 7 hari terakhir</h2><span class="small text-muted-2">pendapatan (Rp) &amp; tiket</span></div>
        <canvas id="salesChart" height="110" aria-label="Grafik penjualan tujuh hari" role="img"></canvas></div></div>
    <div class="col-xl-4"><div class="tk-card p-4 h-100"><h2 class="h6 fw-bold">Acara populer</h2>
        <?php foreach ($popular as $i => $e): ?><div class="d-flex align-items-center gap-3 py-2 border-bottom"><div class="fw-bold text-muted-2" style="width:18px"><?= $i + 1 ?></div>
            <div class="flex-fill"><div class="small fw-semibold"><?= esc($e['event_name']) ?></div><div class="progress mt-1" style="height:6px"><div class="progress-bar bg-warning" style="width:<?= min(100, (int) $e['sold'] * 100 / max(1, (int) $e['sold'] + (int) $e['available'])) ?>%"></div></div></div>
            <div class="small text-nowrap"><b><?= (int) $e['sold'] ?></b> terjual</div></div><?php endforeach ?>
        <?php if (! $popular): ?><p class="small text-muted-2">Belum ada acara terbit.</p><?php endif ?></div></div>
    <div class="col-xl-8"><div class="tk-card p-4 h-100"><div class="d-flex justify-content-between"><h2 class="h6 fw-bold">Transaksi terbaru</h2><a class="small" href="<?= site_url('admin/bookings') ?>">Semua</a></div>
        <table class="table table-sm mb-0"><thead><tr><th>Kode</th><th>Pemesan</th><th>Acara</th><th class="tk-money">Total</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($recent as $b): ?><tr><td class="mono small"><a href="<?= site_url('admin/bookings/' . $b['booking_code']) ?>"><?= esc($b['booking_code']) ?></a></td><td class="small"><?= esc($b['customer_name']) ?></td><td class="small"><?= esc($b['event_name']) ?></td><td class="tk-money small"><?= rupiah($b['total_amount']) ?></td><td><?= status_badge($b['status']) ?></td></tr><?php endforeach ?>
        </tbody></table></div></div>
    <div class="col-xl-4"><div class="tk-card p-4 h-100"><h2 class="h6 fw-bold">Rekap check-in</h2>
        <?php foreach ($attendance as $a): $pct = $a['issued'] ? round(100 * $a['used'] / $a['issued']) : 0; ?>
            <div class="py-2 border-bottom"><div class="d-flex justify-content-between small"><span class="fw-semibold"><?= esc($a['event_name']) ?></span><span><?= (int) $a['used'] ?>/<?= (int) $a['issued'] ?></span></div>
            <div class="progress mt-1" style="height:6px"><div class="progress-bar" style="width:<?= $pct ?>%"></div></div></div>
        <?php endforeach ?><?php if (! $attendance): ?><p class="small text-muted-2">Belum ada e-tiket terbit.</p><?php endif ?></div></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const d = <?= json_encode($chart) ?>;
new Chart(document.getElementById('salesChart'), {
  data: { labels: d.labels, datasets: [
    { type: 'bar', label: 'Pendapatan', data: d.amount, backgroundColor: '#2563EB', borderRadius: 8, yAxisID: 'y' },
    { type: 'line', label: 'Tiket', data: d.qty, borderColor: '#F59E0B', backgroundColor: '#F59E0B', tension: .35, yAxisID: 'y1' } ] },
  options: { animation: false, plugins: { legend: { position: 'bottom' } }, scales: {
    y: { beginAtZero: true, ticks: { callback: v => 'Rp' + (v / 1000).toLocaleString('id-ID') + 'rb' } }, y1: { position: 'right', beginAtZero: true, grid: { display: false }, ticks: { precision: 0 } } } }
});
</script>
<?= $this->endSection() ?>
