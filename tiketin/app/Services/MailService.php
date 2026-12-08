<?php

namespace App\Services;

use App\Libraries\Pdf;
use App\Models\BookingModel;
use App\Models\ETicketModel;

/**
 * Pengiriman email (FR-050, FR-004). Bila SMTP belum dikonfigurasi (email.SMTPHost kosong),
 * email disimpan sebagai file .eml di writable/outbox agar alur tetap bisa diuji secara lokal.
 */
class MailService
{
    public function send(string $to, string $subject, string $html, array $attachments = []): string
    {
        $config = config('Email');

        if (empty($config->SMTPHost)) {
            $dir = WRITEPATH . 'outbox/';
            is_dir($dir) || mkdir($dir, 0775, true);
            $boundary = 'tk' . bin2hex(random_bytes(8));
            $eml = "From: {$config->fromName} <{$config->fromEmail}>\r\nTo: {$to}\r\nSubject: {$subject}\r\n"
                . 'Date: ' . date(DATE_RFC2822) . "\r\nMIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n\r\n"
                . "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n{$html}\r\n";
            foreach ($attachments as $name => $bytes) {
                $eml .= "--{$boundary}\r\nContent-Type: application/pdf; name=\"{$name}\"\r\nContent-Transfer-Encoding: base64\r\n"
                    . "Content-Disposition: attachment; filename=\"{$name}\"\r\n\r\n" . chunk_split(base64_encode($bytes)) . "\r\n";
            }
            $file = $dir . date('Ymd-His') . '-' . preg_replace('/[^a-z0-9]+/i', '-', $to) . '.eml';
            file_put_contents($file, $eml . "--{$boundary}--\r\n");

            return 'outbox:' . basename($file);
        }

        $email = service('email');
        $email->setTo($to)->setSubject($subject)->setMessage($html)->setMailType('html');
        foreach ($attachments as $name => $bytes) {
            $email->attach($bytes, 'attachment', $name, 'application/pdf');
        }
        if (! $email->send(false)) {
            throw new \RuntimeException($email->printDebugger(['headers']));
        }

        return 'smtp';
    }

    /** Mengirim semua e-tiket booking (PDF terlampir) ke email pemesan. */
    public function sendTickets(string $bookingCode): string
    {
        $booking = (new BookingModel())->findByCode($bookingCode);
        $tickets = (new ETicketModel())->forBooking((int) $booking['id']);
        if ($tickets === []) {
            return 'no-ticket';
        }
        $qr = new QRCodeService();
        foreach ($tickets as &$t) {
            $t['qr'] = $qr->dataUri($t['qr_token'], true);
        }
        $pdf  = Pdf::render('pdf/tickets', ['tickets' => $tickets, 'booking' => $booking]);
        $html = view('emails/tickets', ['booking' => $booking, 'tickets' => $tickets]);
        $via  = $this->send($booking['customer_email'], 'E-tiket ' . $booking['event_name'] . ' (' . $bookingCode . ')', $html,
            ['E-Tiket-' . $bookingCode . '.pdf' => $pdf]);

        db_connect()->table('e_tickets')->whereIn('id', array_column($tickets, 'id'))->update(['emailed_at' => date('Y-m-d H:i:s')]);

        return $via;
    }
}
