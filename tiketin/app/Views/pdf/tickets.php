<!doctype html><html><head><meta charset="utf-8"><style>
@page { margin: 26px; } body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #0f172a; }
.tkt { width: 100%; border-collapse: collapse; border: 1.5px solid #123B72; margin-bottom: 18px; page-break-inside: avoid; }
.main { background: #123B72; color: #fff; padding: 16px 18px; vertical-align: top; }
.side { width: 210px; text-align: center; padding: 12px; border-left: 2px dashed #94a3b8; vertical-align: middle; }
.lbl { font-size: 8px; text-transform: uppercase; letter-spacing: 1px; color: #9fb4d6; } .val { font-size: 11px; margin-bottom: 6px; }
h2 { margin: 2px 0 10px; font-size: 17px; } .chip { background: #F59E0B; color: #1f1300; padding: 2px 8px; border-radius: 8px; font-size: 9px; font-weight: bold; }
.code { font-family: 'DejaVu Sans Mono', monospace; font-weight: bold; font-size: 13px; } .muted { color: #64748b; font-size: 9px; }
.used { color: #16a34a; border: 2px solid #16a34a; padding: 2px 6px; font-weight: bold; }
</style></head><body>
<?php foreach ($tickets as $t): ?>
<table class="tkt"><tr>
  <td class="main">
    <span class="lbl">E-Tiket TIKETIN</span> &nbsp; <span class="chip"><?= esc($t['ticket_name']) ?></span>
    <h2><?= esc($t['event_name']) ?></h2>
    <table style="width:100%;color:#fff"><tr>
      <td style="width:50%"><div class="lbl">Nama peserta</div><div class="val"><?= esc($t['attendee_name']) ?></div></td>
      <td><div class="lbl">Tanggal &amp; waktu</div><div class="val"><?= tgl($t['event_date']) ?>, <?= jam($t['start_time']) ?>–<?= jam($t['end_time']) ?> WIB</div></td></tr>
      <tr><td><div class="lbl">Lokasi</div><div class="val"><?= esc($t['venue']) ?>, <?= esc($t['city']) ?></div></td>
      <td><div class="lbl">Nomor booking</div><div class="val"><?= esc($t['booking_code']) ?></div></td></tr>
      <tr><td colspan="2"><div class="lbl">Alamat</div><div class="val"><?= esc($t['address']) ?></div></td></tr></table>
  </td>
  <td class="side">
    <img src="<?= $t['qr'] ?>" style="width:165px;height:165px">
    <div class="code"><?= esc($t['ticket_code']) ?></div>
    <div style="margin-top:4px"><?= $t['status'] === 'used' ? '<span class="used">SUDAH CHECK-IN</span>' : ($t['status'] === 'valid' ? 'Status: VALID' : 'Status: DIBATALKAN') ?></div>
    <div class="muted" style="margin-top:6px">Satu QR berlaku untuk satu kali check-in.</div>
  </td></tr></table>
<?php endforeach ?>
<div class="muted">Dicetak <?= date('d/m/Y H:i') ?> WIB · TIKETIN Online Ticket Booking &amp; Management System</div>
</body></html>
