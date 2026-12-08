<?php

namespace App\Libraries;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Pembungkus Dompdf: view CI4 → byte PDF. Gambar dikirim sebagai data URI (tanpa akses remote). */
class Pdf
{
    public static function render(string $view, array $data, string $orientation = 'portrait', string $paper = 'A4'): string
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->setChroot(FCPATH);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view($view, $data));
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        return $dompdf->output();
    }
}
