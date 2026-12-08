<?php

namespace App\Filters;

use App\Services\BookingService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Melepas stok booking yang kedaluwarsa sebelum request diproses, sehingga sisa tiket
 * yang tampil selalu akurat walau cron `php spark bookings:expire` belum berjalan.
 */
class HousekeepingFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        (new BookingService())->expireDue();

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
