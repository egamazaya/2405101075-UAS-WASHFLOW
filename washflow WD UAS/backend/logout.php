<?php
/**
 * WashFlow - Logout Handler
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helper.php';

if (isLoggedIn()) {
    try {
        $pdo = getDBConnection();
        $user = currentUser();
        if ($user) {
            logAktivitas($pdo, $user['id_user'], 'Logout', "User {$user['nama_lengkap']} berhasil keluar dari sistem.");
        }
    } catch (Exception $e) {
        // Silently continue
    }
}

// Hapus seluruh session
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Mulai sesi baru untuk pesan flash
session_start();
setFlash('info', 'Anda telah berhasil keluar dari sistem.');
header('Location: ' . BASE_URL . 'login.php');
exit;
