<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routing TIKETIN (PRD bab 10). Endpoint utama mengikuti tabel 10.1; route tambahan
 * (lupa sandi, sandbox gateway, check-in, dsb.) melengkapi kebutuhan fungsional.
 *
 * @var RouteCollection $routes
 */

// ---------------- Publik ----------------
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// ---------------- Autentikasi ----------------
$routes->group('', ['filter' => 'guest'], static function (RouteCollection $routes): void {
    $routes->get('login', 'AuthController::login');
    $routes->post('auth/login', 'AuthController::processLogin');
    $routes->get('register', 'AuthController::register');
    $routes->post('auth/register', 'AuthController::processRegister');
    $routes->get('forgot-password', 'AuthController::forgot');
    $routes->post('auth/forgot-password', 'AuthController::processForgot');
    $routes->get('reset-password/(:alphanum)', 'AuthController::reset/$1');
    $routes->post('auth/reset-password', 'AuthController::processReset');
});
$routes->post('logout', 'AuthController::logout');

// ---------------- Webhook payment gateway (tanpa sesi & CSRF; diverifikasi signature) ----------------
$routes->post('webhooks/payment', 'PaymentController::webhook');

// ---------------- Akun (semua peran) ----------------
$routes->group('account', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('profile', 'ProfileController::index');
    $routes->post('profile', 'ProfileController::update');
    $routes->post('password', 'ProfileController::password');
});

// ---------------- Customer ----------------
$routes->group('customer', ['filter' => ['auth', 'role:customer']], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'CustomerController::index');
    $routes->get('checkout/(:num)', 'BookingController::checkout/$1');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings', 'BookingController::index');
    $routes->get('bookings/(:segment)/receipt', 'BookingController::receipt/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('payments', 'PaymentController::store');
    $routes->post('payments/(:segment)/proof', 'PaymentController::proof/$1');
    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::pdf/$1');
    $routes->get('tickets/(:segment)', 'ETicketController::show/$1');
});

// Halaman gateway sandbox (meniru halaman bayar penyedia payment gateway).
$routes->group('sandbox', ['filter' => ['auth', 'role:customer']], static function (RouteCollection $routes): void {
    $routes->get('pay/(:segment)', 'SandboxController::pay/$1');
    $routes->post('pay/(:segment)', 'SandboxController::complete/$1');
});

// ---------------- Panel pengelola ----------------
$routes->group('admin', ['filter' => ['auth', 'role:super_admin,organizer,officer']], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'DashboardController::index');
    // Check-in & riwayat (officer hanya acara yang ditugaskan)
    $routes->get('checkin', 'ValidationController::index');
    $routes->post('checkin/validate', 'ValidationController::validateTicket');
    $routes->get('checkin/history', 'ValidationController::history');
});

$routes->group('admin', ['filter' => ['auth', 'role:super_admin,organizer'], 'namespace' => 'App\Controllers\Admin'], static function (RouteCollection $routes): void {
    // Acara (resource: GET/POST/PUT/DELETE sesuai PRD 10.1)
    $routes->get('events/(:num)/officers', 'EventController::officers/$1');
    $routes->post('events/(:num)/officers', 'EventController::saveOfficers/$1');
    $routes->post('events/(:num)/restore', 'EventController::restore/$1');
    $routes->resource('events', ['controller' => 'EventController', 'placeholder' => '(:num)', 'except' => 'show']);
    // Kategori tiket per acara
    $routes->get('events/(:num)/tickets', 'TicketController::index/$1');
    $routes->post('events/(:num)/tickets', 'TicketController::store/$1');
    $routes->put('tickets/(:num)', 'TicketController::update/$1');
    $routes->delete('tickets/(:num)', 'TicketController::delete/$1');
    // Pemesanan, pembayaran, e-tiket, laporan
    $routes->get('bookings', 'BookingController::index');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/refund', 'BookingController::refund/$1');
    $routes->get('payments', 'PaymentController::index');
    $routes->get('payments/(:segment)/proof', 'PaymentController::proof/$1');
    $routes->post('payments/(:segment)/verify', 'PaymentController::verify/$1');
    $routes->get('tickets', 'TicketController::issued');
    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/export/(:alpha)', 'ReportController::export/$1');
});

$routes->group('admin', ['filter' => ['auth', 'role:super_admin'], 'namespace' => 'App\Controllers\Admin'], static function (RouteCollection $routes): void {
    $routes->post('users/(:num)/toggle', 'UserController::toggle/$1');
    $routes->resource('users', ['controller' => 'UserController', 'placeholder' => '(:num)', 'except' => 'show']);
    $routes->get('categories', 'CategoryController::index');
    $routes->post('categories', 'CategoryController::store');
    $routes->put('categories/(:num)', 'CategoryController::update/$1');
    $routes->delete('categories/(:num)', 'CategoryController::delete/$1');
    $routes->get('settings', 'SettingController::index');
    $routes->post('settings', 'SettingController::update');
    $routes->get('activity', 'SettingController::activity');
});
