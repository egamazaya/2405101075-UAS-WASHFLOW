<?php
/**
 * Konfigurasi Database WashFlow
 * Menggunakan PDO (PHP Data Objects) dengan Prepared Statements
 */

// Parameter koneksi database MySQL/MariaDB
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'washflow');

function getDBConnection() {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Tampilan ramah pengguna bila database belum diimport/dibuat
            $errCode = $e->getCode();
            $errMsg = $e->getMessage();
            
            // Cek apakah error karena database washflow belum ada
            if (strpos($errMsg, 'Unknown database') !== false || $errCode == 1049) {
                header('Location: install.php');
                exit;
            }

            die("
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 60px auto; padding: 25px; border-radius: 10px; border: 1px solid #fed7aa; background-color: #fff7ed; color: #9a3412;'>
                    <h3 style='margin-top:0;'>⚠️ Gagal Terhubung ke Database MySQL</h3>
                    <p>Aplikasi WashFlow tidak dapat terhubung ke server MySQL XAMPP.</p>
                    <p><strong>Penyebab umum:</strong></p>
                    <ul>
                        <li>Modul MySQL pada <strong>XAMPP Control Panel</strong> belum di-klik <strong>Start</strong>.</li>
                        <li>Database <code>washflow</code> belum dibuat atau belum di-import.</li>
                    </ul>
                    <p><strong>Pesan Sistem:</strong> " . htmlspecialchars($errMsg) . "</p>
                    <p style='margin-bottom:0;'>
                        <a href='install.php' style='display:inline-block; padding:8px 16px; background:#0284c7; color:#fff; text-decoration:none; border-radius:6px; font-weight:bold;'>Buka Halaman Setup & Instalasi Database &rarr;</a>
                    </p>
                </div>
            ");
        }
    }

    return $pdo;
}
