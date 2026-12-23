<?php
/**
 * WashFlow - Index Router
 * Jika sudah login sebagai Admin -> arahkan ke Dashboard
 * Jika pengunjung umum/pelanggan -> langsung ke Form Pendaftaran Cuci Mandiri (tanpa login)
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/helper.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'pages/dashboard.php');
    exit;
} else {
    header('Location: ' . BASE_URL . 'daftar.php');
    exit;
}
