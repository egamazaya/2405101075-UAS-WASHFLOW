<?php
/**
 * WashFlow - One-Click Database Installer & Seed Runner
 */
require_once __DIR__ . '/config/app.php';

$message = '';
$status = '';
$sqlFile = __DIR__ . '/database/washflow.sql';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'install') {
    $host = $_POST['db_host'] ?? 'localhost';
    $port = $_POST['db_port'] ?? '3306';
    $user = $_POST['db_user'] ?? 'root';
    $pass = $_POST['db_pass'] ?? '';
    $dbname = 'washflow';

    try {
        // Koneksi ke server MySQL tanpa memilih database terlebih dahulu
        $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => true
        ]);

        if (!file_exists($sqlFile)) {
            throw new Exception("File SQL skema tidak ditemukan di: {$sqlFile}");
        }

        $sqlContent = file_get_contents($sqlFile);
        $pdo->exec($sqlContent);

        $status = 'success';
        $message = 'Database `washflow` beserta seluruh tabel dan data sampel berhasil dipasang!';
    } catch (Exception $e) {
        $status = 'danger';
        $message = 'Gagal melakukan instalasi: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalasi Database — WashFlow</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #f1f5f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }
        .installer-box {
            max-width: 650px;
            width: 100%;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
    </style>
</head>
<body>

<div class="installer-box">
    <div class="bg-primary text-white p-4" style="background: linear-gradient(135deg, #0a192f 0%, #0f2b48 100%) !important;">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-database-check fs-1 text-info"></i>
            <div>
                <h4 class="fw-bold mb-1">Setup & Instalasi Database WashFlow</h4>
                <p class="text-white text-opacity-75 mb-0 small">Inisialisasi tabel, relasi, dan data contoh awal secara otomatis</p>
            </div>
        </div>
    </div>

    <div class="p-4">
        <?php if ($status === 'success'): ?>
            <div class="alert alert-success d-flex align-items-center" role="alert">
                <i class="bi bi-check-circle-fill fs-3 me-3 text-success"></i>
                <div>
                    <h5 class="alert-heading fw-bold mb-1">Instalasi Berhasil!</h5>
                    <p class="mb-0 small"><?= htmlspecialchars($message) ?></p>
                </div>
            </div>

            <div class="card bg-light border-0 p-3 mb-4">
                <div class="fw-bold small mb-2 text-dark">Akun Administrator Sistem:</div>
                <div class="row g-2 small">
                    <div class="col-12">
                        <div class="border rounded p-3 bg-white d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-danger mb-1"><i class="bi bi-shield-lock-fill me-1"></i>Administrator</span>
                                <div><strong>Username:</strong> <code>admin</code></div>
                                <div><strong>Password:</strong> <code>admin123</code></div>
                            </div>
                            <div class="text-end text-muted small">
                                <span class="badge bg-success-subtle text-success border border-success">Pelanggan Tanpa Login</span><br>
                                Pelanggan langsung isi data di <code>daftar.php</code>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <a href="login.php" class="btn btn-accent-wf flex-fill py-2 text-center fw-bold">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk sebagai Admin
                </a>
                <a href="daftar.php" class="btn btn-primary flex-fill py-2 text-center fw-bold">
                    <i class="bi bi-plus-circle me-1"></i> Form Daftar Pelanggan
                </a>
                <a href="cek-status.php" class="btn btn-outline-secondary flex-fill py-2 text-center">
                    <i class="bi bi-qr-code me-1"></i> Cek Status Publik
                </a>
            </div>

        <?php else: ?>

            <?php if ($status === 'danger'): ?>
                <div class="alert alert-danger d-flex align-items-center" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-4 me-2 text-danger"></i>
                    <div><?= htmlspecialchars($message) ?></div>
                </div>
            <?php endif; ?>

            <p class="text-muted small">
                Klik tombol di bawah ini untuk membuat database <code>washflow</code> beserta 10 tabel sistem (users, pelanggan, kendaraan, layanan, transaksi, detail_transaksi, pembayaran, penugasan_pencuci, riwayat_poin, log_aktivitas, pengaturan) dan data awal demonstrasi.
            </p>

            <form action="install.php" method="POST">
                <input type="hidden" name="action" value="install">

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-muted">MySQL Host</label>
                        <input type="text" name="db_host" class="form-control" value="localhost" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-muted">MySQL Port</label>
                        <input type="text" name="db_port" class="form-control" value="3306" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-muted">Username Database</label>
                        <input type="text" name="db_user" class="form-control" value="root" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-muted">Password Database</label>
                        <input type="password" name="db_pass" class="form-control" placeholder="(Kosongkan jika default XAMPP)">
                    </div>
                </div>

                <div class="border rounded p-3 bg-light mb-4 small text-muted">
                    <i class="bi bi-info-circle text-primary me-1"></i> Pastikan Apache dan MySQL di XAMPP Control Panel sudah dalam kondisi <strong>Running (Hijau)</strong> sebelum menjalankan instalasi.
                </div>

                <button type="submit" class="btn btn-accent-wf w-100 py-2 fs-6">
                    <i class="bi bi-play-circle-fill me-1"></i> Pasang & Inisialisasi Database Sekarang
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
