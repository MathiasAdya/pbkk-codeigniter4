<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * QR Code e-tiket. Isi QR hanya token acak (64 hex) dengan awalan, bukan nomor urut (PRD 11.4).
 */
class QRCodeService
{
    public const PREFIX = 'TIKETIN:';

    public static function payload(string $token): string
    {
        return self::PREFIX . $token;
    }

    /** Mengambil token dari teks hasil pindai ("TIKETIN:<token>" atau token saja). */
    public static function extractToken(string $scanned): string
    {
        $scanned = trim($scanned);

        return str_starts_with($scanned, self::PREFIX) ? substr($scanned, strlen(self::PREFIX)) : $scanned;
    }

    /** Data URI SVG untuk halaman web; PNG (butuh ekstensi GD) untuk PDF. */
    public function dataUri(string $token, bool $png = false): string
    {
        $options = new QROptions([
            'outputInterface' => $png && extension_loaded('gd') ? QRGdImagePNG::class : QRMarkupSVG::class,
            'eccLevel'        => EccLevel::M,
            'scale'           => 8,
            'addQuietzone'    => true,
            'outputBase64'    => true,
        ]);

        return (new QRCode($options))->render(self::payload($token));
    }
}
