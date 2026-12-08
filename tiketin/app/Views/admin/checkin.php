<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<div class="page-head d-flex justify-content-between align-items-end mb-3"><div><h1>Check-in Peserta</h1><p>Pindai QR e-tiket dengan kamera, unggah foto QR, atau ketik kode tiket.</p></div>
    <form method="get" class="d-flex gap-2"><select class="form-select" name="event" onchange="this.form.submit()" aria-label="Pilih acara">
        <?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= (int) $e['id'] === $eventId ? 'selected' : '' ?>><?= esc($e['event_name']) ?> (<?= tgl($e['event_date'], false) ?>)</option><?php endforeach ?></select></form></div>
<?php if (! $events): ?><div class="tk-card p-5 text-center text-muted-2">Anda belum ditugaskan pada acara apa pun.</div><?php else: ?>
<div class="row g-3">
    <div class="col-lg-6"><div class="tk-card p-3">
        <div class="tk-scan-box" id="scanBox"><video id="video" playsinline muted hidden></video><div class="frame" id="frame" hidden></div>
            <div id="camHint" class="text-center p-4"><i class="bi bi-camera fs-1"></i><div class="small mt-2">Kamera belum aktif</div></div></div>
        <div class="d-flex gap-2 mt-3 flex-wrap"><button class="btn btn-navy" id="btnCam" type="button"><i class="bi bi-camera-video"></i> Aktifkan kamera</button>
            <label class="btn btn-light mb-0"><i class="bi bi-image"></i> Unggah foto QR<input type="file" accept="image/*" id="qrFile" hidden></label></div>
        <form id="manualForm" class="d-flex gap-2 mt-3"><input class="form-control mono" id="manualCode" placeholder="Kode tiket (mis. TXABCD2345) atau isi QR" aria-label="Kode tiket">
            <button class="btn btn-primary text-nowrap">Validasi</button></form>
        <div class="small text-muted-2 mt-2" id="scanSupport"></div>
    </div></div>
    <div class="col-lg-6">
        <div id="result" class="tk-result mb-3" style="border-color:var(--tk-line)"><div class="text-muted-2"><i class="bi bi-upc-scan"></i> Hasil validasi akan tampil di sini.</div></div>
        <div class="tk-card p-3 mb-3"><div class="d-flex justify-content-between"><b class="small">Kehadiran acara ini</b><span class="small" id="sumText"><?= (int) $summary['used'] ?> / <?= (int) $summary['issued'] ?> (<?= $summary['percent'] ?>%)</span></div>
            <div class="progress mt-2" style="height:10px"><div class="progress-bar bg-success" id="sumBar" style="width:<?= $summary['percent'] ?>%"></div></div></div>
        <div class="tk-card p-3"><div class="d-flex justify-content-between"><b class="small">Pindaian terakhir</b><a class="small" href="<?= site_url('admin/checkin/history?event=' . $eventId) ?>">Riwayat lengkap</a></div>
            <table class="table table-sm small mb-0 mt-2"><tbody id="histBody">
            <?php foreach ($history as $h): ?><tr><td><?= date('H:i:s', strtotime($h['checkin_time'])) ?></td><td class="mono"><?= esc($h['ticket_code'] ?? '—') ?></td><td><?= esc($h['attendee_name'] ?? '') ?></td><td><?= status_badge($h['status']) ?></td></tr><?php endforeach ?></tbody></table></div>
    </div>
</div>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<script>
const EVENT_ID = <?= (int) $eventId ?>, URL_VALIDATE = <?= json_encode(site_url('admin/checkin/validate')) ?>;
let csrfName = document.querySelector('meta[name=csrf-name]').content, csrfHash = <?= json_encode(csrf_hash()) ?>, busy = false, lastCode = '', lastAt = 0;
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
async function validate(code) {
    code = code.trim(); if (!code || busy) return; if (code === lastCode && Date.now() - lastAt < 3000) return;
    busy = true; lastCode = code; lastAt = Date.now();
    const body = new FormData(); body.append('code', code); body.append('event_id', EVENT_ID); body.append(csrfName, csrfHash);
    const res = await fetch(URL_VALIDATE, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const d = await res.json(); csrfHash = d.csrf || csrfHash; busy = false; show(d);
}
function show(d) {
    const box = document.getElementById('result'); box.className = 'tk-result mb-3 ' + (d.ok ? 'ok' : 'bad'); box.style.borderColor = '';
    const t = d.ticket;
    box.innerHTML = `<div class="big ${d.ok ? 'text-success' : 'text-danger'}"><i class="bi ${d.ok ? 'bi-check-circle-fill' : 'bi-x-octagon-fill'}"></i> ${d.ok ? 'VALID — silakan masuk' : 'DITOLAK'}</div>
      <div class="mt-1">${esc(d.message)}</div>` + (t ? `<hr class="my-2"><div class="row small g-1"><div class="col-6"><span class="text-muted-2">Peserta</span><br><b>${esc(t.name)}</b></div>
      <div class="col-6"><span class="text-muted-2">Kategori</span><br>${esc(t.category)}</div><div class="col-6"><span class="text-muted-2">Kode tiket</span><br><span class="mono">${esc(t.code)}</span></div>
      <div class="col-6"><span class="text-muted-2">Booking</span><br><span class="mono">${esc(t.booking)}</span></div>${t.checkin_time ? `<div class="col-12"><span class="text-muted-2">Waktu check-in</span><br>${esc(t.checkin_time)}</div>` : ''}</div>` : '');
    if (d.summary) { const p = d.summary.percent; document.getElementById('sumText').textContent = `${d.summary.used} / ${d.summary.issued} (${p}%)`; document.getElementById('sumBar').style.width = p + '%'; }
    const tr = document.createElement('tr'); tr.innerHTML = `<td>${new Date().toLocaleTimeString('id-ID')}</td><td class="mono">${esc(t ? t.code : '—')}</td><td>${esc(t ? t.name : '')}</td><td><span class="badge rounded-pill text-bg-${d.ok ? 'success' : 'danger'} tk-badge">${d.ok ? 'Berhasil' : 'Ditolak'}</span></td>`;
    document.getElementById('histBody').prepend(tr);
}
document.getElementById('manualForm')?.addEventListener('submit', e => { e.preventDefault(); validate(document.getElementById('manualCode').value); });
// Dekoder QR: BarcodeDetector bawaan browser bila ada, selain itu jsQR (mis. Chrome/Edge di Windows).
const detector = 'BarcodeDetector' in window ? new BarcodeDetector({ formats: ['qr_code'] }) : null;
const canvas = document.createElement('canvas'), ctx = canvas.getContext('2d', { willReadFrequently: true });
async function decode(src, w, h) {
    if (detector) { const c = await detector.detect(src).catch(() => []); return c.length ? c[0].rawValue : null; }
    if (!window.jsQR || !w) return null;
    canvas.width = w; canvas.height = h; ctx.drawImage(src, 0, 0, w, h);
    const r = jsQR(ctx.getImageData(0, 0, w, h).data, w, h); return r ? r.data : null;
}
document.getElementById('scanSupport').textContent = detector ? 'Pemindai: BarcodeDetector bawaan browser.' : 'Pemindai: pustaka jsQR (fallback untuk browser tanpa BarcodeDetector).';
document.getElementById('qrFile')?.addEventListener('change', async e => { const f = e.target.files[0]; if (!f) return;
    const img = await createImageBitmap(f); const code = await decode(img, img.width, img.height);
    code ? validate(code) : show({ ok: false, message: 'QR tidak terbaca pada gambar.' }); e.target.value = ''; });
document.getElementById('btnCam')?.addEventListener('click', async () => {
    const v = document.getElementById('video');
    try { v.srcObject = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }); } catch (err) { show({ ok: false, message: 'Kamera tidak dapat diakses: ' + err.message }); return; }
    v.hidden = false; document.getElementById('frame').hidden = false; document.getElementById('camHint').hidden = true; await v.play();
    const loop = async () => { if (v.readyState >= 2) { const code = await decode(v, v.videoWidth, v.videoHeight); if (code) validate(code); } setTimeout(loop, 250); }; loop();
});
</script>
<?= $this->endSection() ?>
