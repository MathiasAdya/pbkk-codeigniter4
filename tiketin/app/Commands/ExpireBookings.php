<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Dijalankan cron tiap menit: php spark bookings:expire (FR-034). */
class ExpireBookings extends BaseCommand
{
    protected $group       = 'TIKETIN';
    protected $name        = 'bookings:expire';
    protected $description = 'Membatalkan booking yang melewati batas waktu pembayaran dan melepas stoknya.';

    public function run(array $params)
    {
        $n = (new BookingService())->expireDue();
        CLI::write("{$n} booking kedaluwarsa diproses.", $n ? 'yellow' : 'green');
    }
}
