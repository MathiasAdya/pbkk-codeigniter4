<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="section">
    <div class="container-xl">
        <p class="kicker mono">§ Kontak</p>
        <h1 class="hero__title">Ada pertanyaan?<br><em>Kirim surat.</em></h1>
        <div class="row g-5 mt-2">
            <div class="col-lg-5 mono">
                <p class="label">Alamat</p><p>Jl. Pasar Baru No. 10, Surabaya</p>
                <p class="label">Email</p><p>halo@shopease.test</p>
                <p class="label">WhatsApp</p><p>0812-0000-1010</p>
            </div>
            <div class="col-lg-7">
                <form class="letter" onsubmit="event.preventDefault(); this.querySelector('.letter__ok').hidden = false;">
                    <label class="mono" for="c-name">Nama</label>
                    <input id="c-name" name="name" required>
                    <label class="mono" for="c-email">Email</label>
                    <input id="c-email" name="email" type="email" required>
                    <label class="mono" for="c-msg">Pesan</label>
                    <textarea id="c-msg" name="message" rows="4" required></textarea>
                    <button class="btn-ink mt-3" type="submit">Kirim pesan →</button>
                    <p class="letter__ok mono mt-3" hidden>✓ Pesan tercatat (demo — belum terhubung ke server).</p>
                </form>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
