<?php
/**
 * Konfigurasi Aplikasi WashFlow
 */

if (session_status() === PHP_SESSION_NONE) {
    // Pengaturan cookie session yang aman
    session_start();
}

// Set zona waktu Indonesia Barat
date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'WashFlow');
define('APP_VERSION', '1.0.0');
define('APP_TAGLINE', 'Sistem Manajemen Usaha Cuci Kendaraan');

// Deteksi Base URL secara dinamis agar portabel (bisa di localhost/washflow atau php -S localhost:8000)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

// Bersihkan trailing slash atau subfolder includes/pages jika dipanggil dari subfolder
$rootFolder = preg_replace('/(\/pages|\/includes|\/api)$/', '', $scriptDir);
if ($rootFolder === '/' || $rootFolder === '\\' || $rootFolder === '.') {
    $rootFolder = '';
}

define('BASE_URL', rtrim($protocol . $host . $rootFolder, '/') . '/');

// Path absolut root proyek di filesystem
define('ROOT_PATH', dirname(__DIR__) . '/');
