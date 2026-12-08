<!doctype html><html><head><meta charset="utf-8"><style>
@page { margin: 26px; } body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #0f172a; }
h1 { font-size: 16px; color: #123B72; margin: 0; } .sub { color: #64748b; margin: 3px 0 10px; }
table { width: 100%; border-collapse: collapse; } th { background: #123B72; color: #fff; text-align: left; padding: 6px; font-size: 9px; }
td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; } tr:nth-child(even) td { background: #F8FAFC; } .r { text-align: right; }
tr.total td { font-weight: bold; background: #FEF3C7; }
</style></head><body>
<h1>TIKETIN — Laporan <?= esc($report['title']) ?></h1>
<div class="sub">Periode <?= tgl($report['from'], false) ?> s.d. <?= tgl($report['to'], false) ?> · <?= count($report['rows']) ?> baris · dibuat oleh <?= esc($by) ?>, <?= date('d/m/Y H:i') ?> WIB</div>
<table><tr><?php foreach ($report['columns'] as $c): ?><th><?= esc($c) ?></th><?php endforeach ?></tr>
<?php foreach ($report['rows'] as $row): ?><tr><?php foreach ($row as $i => $v): ?><td class="<?= in_array($i, $report['money'], true) || is_numeric($v) ? 'r' : '' ?>"><?= in_array($i, $report['money'], true) ? rupiah($v) : esc((string) $v) ?></td><?php endforeach ?></tr><?php endforeach ?>
<?php if ($report['totals']): ?><tr class="total"><?php foreach ($report['totals'] as $i => $v): ?><td class="r"><?= $v === '' ? '' : (in_array($i, $report['money'], true) ? rupiah($v) : esc((string) $v)) ?></td><?php endforeach ?></tr><?php endif ?>
<?php if (! $report['rows']): ?><tr><td colspan="<?= count($report['columns']) ?>">Tidak ada data pada periode ini.</td></tr><?php endif ?>
</table></body></html>
