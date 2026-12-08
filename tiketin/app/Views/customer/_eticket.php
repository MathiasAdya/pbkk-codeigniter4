<div class="tk-eticket<?= $t['status'] === 'used' ? ' used' : '' ?>">
    <div class="main">
        <div class="d-flex justify-content-between"><span class="label">E-Tiket TIKETIN</span><span class="badge text-bg-warning"><?= esc($t['ticket_name']) ?></span></div>
        <div class="fs-5 fw-bold mt-1"><?= esc($t['event_name']) ?></div>
        <div class="row g-2 mt-2 small">
            <div class="col-6"><div class="label">Peserta</div><?= esc($t['attendee_name']) ?></div>
            <div class="col-6"><div class="label">Tanggal &amp; waktu</div><?= tgl($t['event_date']) ?>, <?= jam($t['start_time']) ?>–<?= jam($t['end_time']) ?></div>
            <div class="col-6"><div class="label">Lokasi</div><?= esc($t['venue']) ?>, <?= esc($t['city']) ?></div>
            <div class="col-6"><div class="label">No. booking</div><span class="mono"><?= esc($t['booking_code']) ?></span></div>
        </div>
        <?php if (empty($compact)): ?><div class="small mt-2 opacity-75"><i class="bi bi-geo"></i> <?= esc($t['address']) ?></div><?php endif ?>
    </div>
    <div class="side">
        <?php if (! empty($t['qr'])): ?><img class="qr" src="<?= $t['qr'] ?>" alt="QR Code tiket <?= esc($t['ticket_code']) ?>"><?php else: ?><div class="py-4"><i class="bi bi-qr-code fs-1 text-muted-2"></i></div><?php endif ?>
        <div class="mono fw-bold mt-1"><?= esc($t['ticket_code']) ?></div>
        <div class="mt-1"><?php if ($t['status'] === 'used'): ?><span class="tk-stamp">USED</span><div class="small text-muted-2 mt-1"><?= tgl($t['checkin_time'] ?? $t['used_at'], false, true) ?></div><?php else: ?><?= status_badge($t['status']) ?><?php endif ?></div>
        <?php if (! empty($compact)): ?><div class="d-flex gap-1 justify-content-center mt-2"><a class="btn btn-sm btn-light" href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>">Buka</a><a class="btn btn-sm btn-navy" href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>"><i class="bi bi-download"></i> PDF</a></div><?php endif ?>
    </div>
</div>
