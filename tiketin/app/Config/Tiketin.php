<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Konfigurasi statis TIKETIN. Nilai yang boleh diubah admin saat aplikasi berjalan
 * (biaya admin, batas waktu bayar, dsb.) disimpan di tabel `settings`.
 */
class Tiketin extends BaseConfig
{
    /** Kunci HMAC untuk memverifikasi notifikasi payment gateway (diisi dari .env). */
    public string $gatewaySecret = '';

    /** Nilai awal pengaturan yang dapat diubah admin (tabel settings). */
    public array $defaults = [
        'app_name'                => 'TIKETIN',
        'admin_fee'               => '5000',
        'payment_timeout_minutes' => '15',
        'support_email'           => 'halo@tiketin.test',
        'bank_account'            => 'BCA 123-456-7890 a.n. PT Tiketin Nusantara',
    ];

    /** Batas upload poster (KB) dan tipe yang diizinkan. */
    public int $posterMaxKb = 2048;
    public array $posterMimes = ['image/jpeg', 'image/png', 'image/webp'];

    /** Metode pembayaran yang tersedia. `gateway` = diproses lewat payment gateway (webhook). */
    public array $paymentMethods = [
        'va'       => ['label' => 'Virtual Account', 'gateway' => true,  'icon' => 'bi-bank'],
        'qris'     => ['label' => 'QRIS',            'gateway' => true,  'icon' => 'bi-qr-code'],
        'ewallet'  => ['label' => 'E-Wallet',        'gateway' => true,  'icon' => 'bi-wallet2'],
        'transfer' => ['label' => 'Transfer Bank (konfirmasi manual)', 'gateway' => false, 'icon' => 'bi-receipt'],
    ];
}
