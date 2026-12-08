<!doctype html><html><head><meta charset="utf-8"><style>
@page { margin: 34px; } body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #0f172a; }
.head { background: #123B72; color: #fff; padding: 14px 18px; } .head b { font-size: 18px; }
table.t { width: 100%; border-collapse: collapse; margin-top: 10px; } table.t th { background: #F1F5F9; text-align: left; }
table.t th, table.t td { border-bottom: 1px solid #e2e8f0; padding: 6px 8px; } .r { text-align: right; }
.lunas { color: #16a34a; border: 2px solid #16a34a; padding: 3px 10px; font-weight: bold; font-size: 14px; }
</style></head><body>
<div class="head"><b>TIKETIN</b> &nbsp; Bukti Transaksi</div>
<table style="width:100%;margin-top:14px"><tr>
  <td>No. booking: <b><?= esc($booking['booking_code']) ?></b><br>Pemesan: <?= esc($booking['customer_name']) ?> (<?= esc($booking['customer_email']) ?>)<br>
      Acara: <?= esc($booking['event_name']) ?><br>Jadwal: <?= tgl($booking['event_date']) ?>, <?= jam($booking['start_time']) ?> WIB · <?= esc($booking['venue']) ?></td>
  <td class="r"><span class="lunas"><?= $booking['status'] === 'refunded' ? 'REFUND' : 'LUNAS' ?></span><br><br>
      Ref. pembayaran: <?= esc($payment['payment_reference'] ?? '-') ?><br>Metode: <?= esc(method_label($payment['payment_method'] ?? '')) ?><br>Dibayar: <?= tgl($booking['paid_at'], true, true) ?></td></tr></table>
<table class="t"><tr><th>Kategori tiket</th><th class="r">Harga</th><th class="r">Qty</th><th class="r">Subtotal</th></tr>
<?php foreach ($items as $it): ?><tr><td><?= esc($it['ticket_name']) ?></td><td class="r"><?= rupiah($it['unit_price']) ?></td><td class="r"><?= $it['quantity'] ?></td><td class="r"><?= rupiah($it['subtotal']) ?></td></tr><?php endforeach ?>
<tr><td colspan="3" class="r">Subtotal</td><td class="r"><?= rupiah($booking['subtotal']) ?></td></tr>
<tr><td colspan="3" class="r">Biaya admin</td><td class="r"><?= rupiah($booking['admin_fee']) ?></td></tr>
<tr><td colspan="3" class="r">Diskon</td><td class="r">-<?= rupiah($booking['discount']) ?></td></tr>
<tr><td colspan="3" class="r"><b>Total dibayar</b></td><td class="r"><b><?= rupiah($booking['total_amount']) ?></b></td></tr></table>
<p style="color:#64748b;margin-top:24px">Dokumen ini dibuat otomatis oleh sistem dan sah tanpa tanda tangan. Dicetak <?= date('d/m/Y H:i') ?> WIB.</p>
</body></html>
