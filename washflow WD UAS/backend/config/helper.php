<?php
/**
 * Helper Functions & Utilities WashFlow
 */

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/database.php';

/**
 * Format mata uang Rupiah
 */
function formatRupiah($nominal) {
    return 'Rp ' . number_format((float)$nominal, 0, ',', '.');
}

/**
 * Format tanggal Indonesia
 */
function formatTanggal($datetime, $withTime = true) {
    if (empty($datetime)) return '-';

    $timestamp = strtotime($datetime);
    if (!$timestamp) return '-';

    $bulanIndo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $hari = date('d', $timestamp);
    $bulan = $bulanIndo[(int)date('m', $timestamp)];
    $tahun = date('Y', $timestamp);

    if ($withTime) {
        $jam = date('H:i', $timestamp);
        return "$hari $bulan $tahun $jam WIB";
    }

    return "$hari $bulan $tahun";
}

/**
 * Sanitasi string input pengguna
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Normalisasi nomor HP / WhatsApp
 */
function cleanPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', (string)$phone);
    if (substr($phone, 0, 2) === '62') {
        $phone = '0' . substr($phone, 2);
    }
    return $phone;
}

/**
 * Session Flash Message
 */
function setFlash($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlash() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

/**
 * Render Flash Message Alert HTML
 */
function renderFlashAlert() {
    $flash = getFlash();
    if ($flash) {
        $type = $flash['type'] === 'error' ? 'danger' : $flash['type'];
        $icon = match($type) {
            'success' => 'bi-check-circle-fill',
            'danger' => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            default => 'bi-info-circle-fill'
        };
        return '
        <div class="alert alert-' . htmlspecialchars($type) . ' alert-dismissible fade show d-flex align-items-center shadow-sm" role="alert">
            <i class="bi ' . $icon . ' me-2 fs-5"></i>
            <div>' . htmlspecialchars($flash['message']) . '</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>';
    }
    return '';
}

/**
 * CSRF Token Helpers
 */
function getCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField() {
    $token = getCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

function validateCsrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            die('Error Keamanan: Token CSRF tidak valid atau sesi telah kedaluwarsa.');
        }
    }
}

/**
 * Log Aktivitas Pengguna
 */
function logAktivitas($pdo, $idUser, $aksi, $keterangan) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("INSERT INTO log_aktivitas (id_user, aksi, keterangan, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$idUser, $aksi, $keterangan, $ip]);
    } catch (PDOException $e) {
        error_log("Gagal mencatat log aktivitas: " . $e->getMessage());
    }
}

/**
 * Manajemen Pengaturan Usaha & Poin
 */
function getPengaturan($pdo, $key, $default = '') {
    try {
        $stmt = $pdo->prepare("SELECT nilai_pengaturan FROM pengaturan WHERE nama_pengaturan = ?");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return ($val !== false) ? $val : $default;
    } catch (Exception $e) {
        return $default;
    }
}

function setPengaturan($pdo, $key, $val, $desc = null) {
    $stmt = $pdo->prepare("
        INSERT INTO pengaturan (nama_pengaturan, nilai_pengaturan, deskripsi) 
        VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE nilai_pengaturan = VALUES(nilai_pengaturan)
    ");
    return $stmt->execute([$key, $val, $desc]);
}

/**
 * Autentikasi & Otorisasi
 */
function isLoggedIn() {
    return isset($_SESSION['user']) && !empty($_SESSION['user']['id_user']);
}

function currentUser() {
    return $_SESSION['user'] ?? null;
}

function hasRole($allowedRoles) {
    if (!isLoggedIn()) return false;
    $userRole = strtolower(trim($_SESSION['user']['role'] ?? ''));
    if (is_array($allowedRoles)) {
        $normalized = array_map(static fn($r) => strtolower(trim((string)$r)), $allowedRoles);
        return in_array($userRole, $normalized, true);
    }
    return $userRole === strtolower(trim((string)$allowedRoles));
}

function requireAuth() {
    if (!isLoggedIn()) {
        setFlash('danger', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

if (!function_exists('requireRole')) {
    function requireRole($allowedRoles, ?string $fallbackUrl = null) {
        requireAuth();
        if (!hasRole($allowedRoles)) {
            setFlash('danger', 'Akses ditolak: Dashboard hanya dapat diakses oleh Administrator.');
            $target = $fallbackUrl ?? (BASE_URL . 'pages/transaksi.php');
            header('Location: ' . $target);
            exit;
        }
    }
}

/**
 * Generator Kode Antrean Harian (Unik per hari: Q-YYYYMMDD-001)
 */
function generateKodeAntrean($pdo) {
    $today = date('Ymd');
    $prefix = "Q-{$today}-";

    $stmt = $pdo->prepare("SELECT kode_antrean FROM transaksi WHERE kode_antrean LIKE ? ORDER BY id_transaksi DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $lastCode = $stmt->fetchColumn();

    if ($lastCode) {
        $num = (int)substr($lastCode, strlen($prefix));
        $newNum = $num + 1;
    } else {
        $newNum = 1;
    }

    return $prefix . str_pad($newNum, 3, '0', STR_PAD_LEFT);
}

/**
 * Generator Kode Transaksi (TRX-YYYYMMDD-0001)
 */
function generateKodeTransaksi($pdo) {
    $today = date('Ymd');
    $prefix = "TRX-{$today}-";

    $stmt = $pdo->prepare("SELECT kode_transaksi FROM transaksi WHERE kode_transaksi LIKE ? ORDER BY id_transaksi DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $lastCode = $stmt->fetchColumn();

    if ($lastCode) {
        $num = (int)substr($lastCode, strlen($prefix));
        $newNum = $num + 1;
    } else {
        $newNum = 1;
    }

    return $prefix . str_pad($newNum, 4, '0', STR_PAD_LEFT);
}

/**
 * Generator Nomor Invoice (INV-YYYYMMDD-0001)
 */
function generateNomorInvoice($pdo) {
    $today = date('Ymd');
    $prefix = "INV-{$today}-";

    $stmt = $pdo->prepare("SELECT nomor_invoice FROM pembayaran WHERE nomor_invoice LIKE ? ORDER BY id_pembayaran DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $lastCode = $stmt->fetchColumn();

    if ($lastCode) {
        $num = (int)substr($lastCode, strlen($prefix));
        $newNum = $num + 1;
    } else {
        $newNum = 1;
    }

    return $prefix . str_pad($newNum, 4, '0', STR_PAD_LEFT);
}

/**
 * Badge Status Pencucian
 */
function getStatusPencucianBadge($status) {
    return match($status) {
        'Menunggu' => '<span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i>Menunggu</span>',
        'Dicuci' => '<span class="badge bg-primary"><i class="bi bi-water me-1"></i>Sedang Dicuci</span>',
        'Selesai' => '<span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i>Selesai</span>',
        default => '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>'
    };
}

/**
 * Badge Status Pembayaran
 */
function getStatusPembayaranBadge($status) {
    return match($status) {
        'Belum Lunas' => '<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Belum Lunas</span>',
        'Dibayar' => '<span class="badge bg-success"><i class="bi bi-patch-check-fill me-1"></i>Lunas</span>',
        'Dibatalkan' => '<span class="badge bg-dark"><i class="bi bi-slash-circle me-1"></i>Dibatalkan</span>',
        default => '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>'
    };
}

/**
 * Badge Peran Pengguna
 */
function getRoleBadge($role) {
    return match($role) {
        'admin' => '<span class="badge bg-danger"><i class="bi bi-shield-lock-fill me-1"></i>Admin</span>',
        'kasir' => '<span class="badge bg-primary"><i class="bi bi-person-badge-fill me-1"></i>Kasir</span>',
        'pencuci' => '<span class="badge bg-info text-dark"><i class="bi bi-tools me-1"></i>Pencuci</span>',
        default => '<span class="badge bg-secondary">' . htmlspecialchars($role) . '</span>'
    };
}

/**
 * Hitung Durasi Pencucian
 */
function hitungDurasi($mulai, $selesai) {
    if (empty($mulai) || empty($selesai)) return '-';
    $start = strtotime($mulai);
    $end = strtotime($selesai);
    $diff = $end - $start;
    if ($diff < 0) return '-';
    $minutes = round($diff / 60);
    return $minutes . ' menit';
}