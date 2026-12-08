<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto">
  <div style="background:#123B72;color:#fff;padding:18px 22px;border-radius:12px 12px 0 0"><b style="font-size:20px">TIKETIN</b></div>
  <div style="border:1px solid #e2e8f0;border-top:0;padding:22px;border-radius:0 0 12px 12px">
    <p>Halo <?= esc($booking['customer_name']) ?>,</p>
    <p>Pembayaran untuk pemesanan <b><?= esc($booking['booking_code']) ?></b> sudah kami terima. Berikut e-tiket untuk
       <b><?= esc($booking['event_name']) ?></b> (<?= tgl($booking['event_date']) ?>, <?= jam($booking['start_time']) ?> WIB, <?= esc($booking['venue']) ?>).</p>
    <ul><?php foreach ($tickets as $t): ?><li><?= esc($t['ticket_code']) ?> — <?= esc($t['attendee_name']) ?> (<?= esc($t['ticket_name']) ?>)</li><?php endforeach ?></ul>
    <p>File PDF terlampir. Tunjukkan QR Code pada petugas saat check-in. Satu QR hanya berlaku untuk satu kali masuk.</p>
  </div>
</div>
