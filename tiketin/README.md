# TIKETIN — Online Ticket Booking & Management System

Tugas PBKK (D) Pertemuan 14 — CodeIgniter 4.7, mengikuti `../PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf`.
Laporan: `../laporan_tiketin.html` (sumber) dan `../laporan_tiketin_blogger.html` (siap tempel ke Blogger, gambar base64).

## Fitur
- 4 peran (RBAC): Super Admin, Event Organizer, Ticket Officer, Customer.
- Katalog acara + pencarian/filter, kategori tiket (harga, kuota, periode jual, maks/pesanan).
- Booking dengan reservasi stok (`SELECT … FOR UPDATE` + `CHECK` constraint), batas bayar 15 menit, auto-expired.
- Pembayaran: gateway sandbox internal (VA/QRIS/e-wallet) dengan callback ber-signature SHA-512 + anti-replay,
  serta transfer manual dengan unggah bukti dan verifikasi admin. Refund.
- E-tiket: kode unik + QR token acak, PDF, email (outbox bila SMTP kosong).
- Check-in: kamera / foto QR (BarcodeDetector atau jsQR) / kode manual, anti pemakaian ulang, riwayat & rekap.
- 7 laporan (PDF & Excel), dashboard + grafik, log aktivitas, pengaturan.

## Menjalankan
```bash
composer install
cp env .env              # isi database, baseURL, dan tiketin.gatewaySecret (hex acak)
php spark migrate
php spark db:seed DemoSeeder
php -d extension=intl -d extension=gd -d extension=zip -S localhost:8084 -t public vendor/codeigniter4/framework/system/rewrite.php
```
Opsional (cron tiap menit): `php spark bookings:expire` — booking kedaluwarsa juga diproses otomatis pada setiap request.

Akun demo (sandi `Tiketin#2026`): `admin@tiketin.test`, `organizer@tiketin.test`, `organizer2@tiketin.test`,
`officer@tiketin.test`, `officer2@tiketin.test`, `customer@tiketin.test`.

## Pengujian
```bash
php vendor/bin/phpunit          # database tiketin_test (lihat .env: database.tests.*)
```
UAT + security test HTTP (34 skenario) dijalankan dengan skrip Python terpisah terhadap server yang sedang berjalan.

## Struktur penting
| Path | Isi |
|---|---|
| `app/Config/Routes.php` | Endpoint PRD 10.1 per peran |
| `app/Config/Tiketin.php` | Server key gateway, default pengaturan, metode bayar |
| `app/Services/` | Booking, Payment, Ticket, QRCode, Report, Mail |
| `app/Filters/` | Auth, Guest, Role (RBAC), Housekeeping |
| `app/Database/` | Migrasi skema + DemoSeeder |
| `tests/unit/TiketinServicesTest.php` | Unit/integration test aturan bisnis |
