<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ShopEase — Frontend (Praktikum 3: Routing, Controller, View)
$routes->get('/', 'HomeController::index');
$routes->get('catalog', 'HomeController::catalog');
$routes->get('about', 'HomeController::about');
$routes->get('contact', 'HomeController::contact');

// ShopEase — Authentication System (Praktikum 4)
// Halaman tamu: hanya untuk yang belum masuk.
$routes->group('', ['filter' => 'tamu'], static function ($routes) {
    $routes->get('masuk', 'AuthController::loginForm');
    $routes->post('masuk', 'AuthController::login');
    $routes->get('daftar', 'AuthController::registerForm');
    $routes->post('daftar', 'AuthController::register');
});

// Keluar hanya lewat POST (+ CSRF) agar tidak bisa dipicu tautan/gambar.
$routes->post('keluar', 'AuthController::logout', ['filter' => 'pintu']);

// Kartu Anggota: semua peran yang sudah masuk.
$routes->group('kartu', ['filter' => 'pintu'], static function ($routes) {
    $routes->get('/', 'MemberController::card');
    $routes->post('profil', 'MemberController::updateProfile');
    $routes->post('sandi', 'MemberController::changePassword');
});

// Dapur: panel internal. Filter dijalankan berurutan: pintu → peran.
$routes->group('dapur', ['filter' => ['pintu', 'peran:admin,operator']], static function ($routes) {
    $routes->get('/', 'StaffController::index');
});
$routes->group('dapur/anggota', ['filter' => ['pintu', 'peran:admin']], static function ($routes) {
    $routes->get('/', 'StaffController::members');
    $routes->post('(:num)/saklar', 'StaffController::toggle/$1');
});

// Rak (produk) & lorong (kategori): admin dan operator. Semua mutasi POST + CSRF global.
$routes->group('dapur/produk', ['filter' => ['pintu', 'peran:admin,operator']], static function ($routes) {
    $routes->get('/', 'ProductController::index');
    $routes->get('tambah', 'ProductController::create');
    $routes->post('/', 'ProductController::store');
    $routes->get('(:num)/ubah', 'ProductController::edit/$1');
    $routes->post('(:num)/ubah', 'ProductController::update/$1');
    $routes->post('(:num)/hapus', 'ProductController::delete/$1');
    $routes->post('(:num)/stok', 'ProductController::stock/$1');
    $routes->post('(:num)/gambar/(:num)/utama', 'ProductController::makePrimary/$1/$2');
    $routes->post('(:num)/gambar/(:num)/hapus', 'ProductController::deleteImage/$1/$2');
});

$routes->group('dapur/kategori', ['filter' => ['pintu', 'peran:admin,operator']], static function ($routes) {
    $routes->get('/', 'CategoryController::index');
    $routes->post('/', 'CategoryController::store');
    $routes->get('(:num)/ubah', 'CategoryController::edit/$1');
    $routes->post('(:num)/ubah', 'CategoryController::update/$1');
    $routes->post('(:num)/hapus', 'CategoryController::delete/$1');
});
