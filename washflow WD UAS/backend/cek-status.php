<?php
/**
 * WashFlow - Cek Status Kendaraan Publik (Tanpa Login)
 * Akses via browser atau pindai QR Code pada nota / struk antrean
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helper.php';

$kode = trim($_GET['kode'] ?? '');
$hasil = null;
$errorMsg = '';

if (!empty($kode)) {
    try {
        $pdo = getDBConnection();
        $query = "
            SELECT 
                t.id_transaksi,
                t.kode_transaksi,
                t.kode_antrean,
                t.waktu_masuk,
                t.waktu_mulai,
                t.waktu_selesai,
                t.status_pencucian,
                t.status_pembayaran,
                k.plat_nomor,
                k.jenis_kendaraan,
                k.merek,
                k.model,
                k.warna,
                l.nama_layanan,
                l.estimasi_durasi,
                u.nama_lengkap AS nama_pencuci
            FROM transaksi t
            JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
            LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
            LEFT JOIN layanan l ON dt.id_layanan = l.id_layanan
            LEFT JOIN penugasan_pencuci pp ON t.id_transaksi = pp.id_transaksi
            LEFT JOIN users u ON pp.id_pencuci = u.id_user
            WHERE t.kode_antrean = ? OR t.kode_transaksi = ? OR k.plat_nomor = ?
            ORDER BY t.id_transaksi DESC
            LIMIT 1
        ";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$kode, $kode, strtoupper($kode)]);
        $hasil = $stmt->fetch();

        if (!$hasil) {
            $errorMsg = 'Data antrean tidak ditemukan. Mohon periksa kembali kode antrean atau plat nomor Anda.';
        }
    } catch (Exception $e) {
        $errorMsg = 'Terjadi kesalahan sistem saat mencari data antrean.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Pencucian Kendaraan — WashFlow</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🚿</text></svg>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <?php if ($hasil && $hasil['status_pencucian'] !== 'Selesai'): ?>
        <!-- Auto refresh setiap 30 detik untuk update status otomatis jika belum selesai -->
        <meta http-equiv="refresh" content="30">
    <?php endif; ?>
    <style>
        body {
            background-color: #f8fafc;
            min-height: 100vh;
        }
        .header-public {
            background: linear-gradient(135deg, #0a192f 0%, #0f2b48 100%);
            color: #ffffff;
            padding: 3rem 1rem 4rem 1rem;
            text-align: center;
        }
        .content-box {
            margin-top: -2.5rem;
        }
    </style>
</head>
<body>

<!-- Header Banner -->
<header class="header-public">
    <div class="container" style="max-width: 680px;">
        <div class="d-inline-flex align-items-center gap-2 mb-2">
            <i class="bi bi-water text-info fs-2"></i>
            <span class="fs-3 fw-bold tracking-tight">Wash<span class="text-info">Flow</span></span>
        </div>
        <h2 class="fw-bold mb-1">Pelacakan Status Kendaraan</h2>
        <p class="text-white text-opacity-75 small mb-0">Pantau proses pencucian kendaraan Anda secara langsung dan real-time</p>
    </div>
</header>

<main class="container content-box mb-5" style="max-width: 680px;">
    <!-- Navigasi Cepat Pelanggan -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="daftar.php" class="btn btn-sm btn-primary shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> Daftar Cuci Baru (Pelanggan)
        </a>
        <a href="login.php" class="btn btn-sm btn-light border shadow-sm">
            <i class="bi bi-shield-lock me-1"></i> Login Admin
        </a>
    </div>

    <?php if (isset($_GET['registered']) && $hasil): ?>
        <div class="alert alert-success d-flex align-items-center shadow-sm rounded-4 p-3 mb-4" role="alert">
            <i class="bi bi-check-circle-fill fs-2 me-3 text-success"></i>
            <div>
                <h5 class="alert-heading fw-bold mb-1">Pendaftaran Antrean Berhasil!</h5>
                <p class="mb-0 small">
                    Nomor Antrean Anda: <strong><?= htmlspecialchars($hasil['kode_antrean']) ?></strong> (Plat: <strong><?= htmlspecialchars($hasil['plat_nomor']) ?></strong>). Silakan bawa kendaraan Anda ke area antrean masuk.
                </p>
            </div>
        </div>
    <?php endif; ?>
    <!-- Form Pencarian Kode -->
    <div class="card shadow-sm border-0 rounded-4 p-3 mb-4 bg-white">
        <form action="cek-status.php" method="GET">
            <label class="form-label small fw-semibold text-muted">Masukkan Kode Antrean, Kode Transaksi, atau Plat Nomor:</label>
            <div class="input-group">
                <input type="text" name="kode" class="form-control form-control-lg input-plat" placeholder="Contoh: Q-20261102-001 atau B 1234 ABC" value="<?= htmlspecialchars($kode) ?>" required autofocus>
                <button type="submit" class="btn btn-accent-wf px-4">
                    <i class="bi bi-search me-1"></i> Cari
                </button>
            </div>
            <div class="form-text small mt-2">
                <i class="bi bi-shield-lock me-1 text-success"></i> Privasi Anda terjaga. Informasi nomor telepon dan alamat pelanggan tidak ditampilkan ke publik.
            </div>
        </form>
    </div>

    <!-- Error Message -->
    <?php if (!empty($errorMsg)): ?>
        <div class="alert alert-warning d-flex align-items-center shadow-sm rounded-3 py-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-3 me-3 text-warning"></i>
            <div>
                <div class="fw-bold">Pencarian Tidak Ditemukan</div>
                <div class="small"><?= htmlspecialchars($errorMsg) ?></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Hasil Pelacakan -->
    <?php if ($hasil): ?>
        <?php
            $statusCuci = $hasil['status_pencucian'];
            $statusBayar = $hasil['status_pembayaran'];
            
            // Hitung estimasi waktu selesai
            $estimasiMenit = (int)($hasil['estimasi_durasi'] ?? 30);
            $waktuMasukTs = strtotime($hasil['waktu_masuk']);
            $estimasiSelesaiTs = $waktuMasukTs + ($estimasiMenit * 60);
            $estimasiSelesaiFormatted = date('H:i', $estimasiSelesaiTs) . ' WIB';
            
            // Logika status stepper
            $step1 = true;
            $step2 = ($statusCuci === 'Dicuci' || $statusCuci === 'Selesai');
            $step3 = ($statusCuci === 'Selesai');
            $step4 = ($statusCuci === 'Selesai' && $statusBayar === 'Dibayar');
        ?>
        <div class="card shadow-sm border-0 rounded-4 overflow-hidden bg-white mb-4">
            <!-- Header Status Box -->
            <div class="p-4 border-bottom bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="badge bg-dark px-3 py-2 fs-6 plate-badge"><?= htmlspecialchars($hasil['plat_nomor']) ?></span>
                    <div class="mt-2 text-muted small">
                        <strong><?= htmlspecialchars($hasil['merek'] . ' ' . $hasil['model']) ?></strong> • <?= htmlspecialchars($hasil['jenis_kendaraan']) ?>
                        <?php if (!empty($hasil['warna'])): ?> (<?= htmlspecialchars($hasil['warna']) ?>)<?php endif; ?>
                    </div>
                </div>
                <div class="text-sm-end">
                    <span class="badge bg-primary px-3 py-2 fs-6">Antrean: <?= htmlspecialchars($hasil['kode_antrean']) ?></span>
                    <div class="mt-2 text-muted small">Masuk: <?= date('H:i', strtotime($hasil['waktu_masuk'])) ?> WIB</div>
                </div>
            </div>

            <div class="p-4">
                <!-- Stepper Progress Tracker -->
                <div class="progress-stepper">
                    <div class="step-item <?= $step1 ? ($step2 ? 'completed' : 'active') : '' ?>">
                        <div class="step-icon"><i class="bi bi-clock-history"></i></div>
                        <div class="step-title">Menunggu</div>
                    </div>
                    <div class="step-item <?= $step2 ? ($step3 ? 'completed' : 'active') : '' ?>">
                        <div class="step-icon"><i class="bi bi-water"></i></div>
                        <div class="step-title">Sedang Dicuci</div>
                    </div>
                    <div class="step-item <?= $step3 ? ($step4 ? 'completed' : 'active') : '' ?>">
                        <div class="step-icon"><i class="bi bi-check2-circle"></i></div>
                        <div class="step-title">Selesai Cuci</div>
                    </div>
                    <div class="step-item <?= $step4 ? 'completed' : '' ?>">
                        <div class="step-icon"><i class="bi bi-bag-check-fill"></i></div>
                        <div class="step-title">Siap Diambil</div>
                    </div>
                </div>

                <!-- Info Card Detail -->
                <div class="border rounded-3 p-3 bg-light mt-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="text-muted small">Paket Layanan:</div>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($hasil['nama_layanan'] ?? 'Cuci Kendaraan') ?></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small">Petugas Pencuci:</div>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($hasil['nama_pencuci'] ?? 'Sedang dialokasikan') ?></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small">Status Saat Ini:</div>
                            <div class="mt-1">
                                <?= getStatusPencucianBadge($hasil['status_pencucian']) ?>
                                <?= getStatusPembayaranBadge($hasil['status_pembayaran']) ?>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small">Estimasi Waktu Selesai:</div>
                            <div class="fw-bold fs-5 text-primary">
                                <?php if ($statusCuci === 'Selesai'): ?>
                                    <span class="text-success"><i class="bi bi-check-circle me-1"></i>Sudah Selesai</span>
                                <?php else: ?>
                                    <i class="bi bi-alarm me-1"></i><?= $estimasiSelesaiFormatted ?>
                                    <span class="small text-muted fw-normal">(± <?= $estimasiMenit ?> menit)</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Banner Informasi Status Dinamis -->
                <div class="mt-3 p-3 rounded-3 text-center small <?= $statusCuci === 'Selesai' ? 'bg-success-subtle text-success-emphasis border border-success' : 'bg-info-subtle text-info-emphasis border border-info' ?>">
                    <?php if ($statusCuci === 'Menunggu'): ?>
                        <i class="bi bi-hourglass-split me-1"></i> Kendaraan Anda sedang berada di antrean pit cuci. Tim kami akan segera memulai proses pembersihan.
                    <?php elseif ($statusCuci === 'Dicuci'): ?>
                        <i class="bi bi-water me-1"></i> Kendaraan Anda sedang dicuci dengan teliti oleh petugas. Mohon menunggu dengan nyaman.
                    <?php else: ?>
                        <i class="bi bi-check-circle-fill me-1"></i> Kendaraan Anda telah selesai dicuci dan siap diambil! Silakan lakukan penyelesaian pembayaran di kasir.
                    <?php endif; ?>
                </div>

                <div class="text-center mt-3 text-muted small">
                    <i class="bi bi-arrow-repeat me-1"></i> Halaman diperbarui otomatis secara real-time. Terakhir diperiksa pukul <?= date('H:i:s') ?> WIB.
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="text-center mt-4">
        <a href="login.php" class="text-decoration-none small text-muted">
            <i class="bi bi-lock me-1"></i> Akses Karyawan & Kasir
        </a>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
