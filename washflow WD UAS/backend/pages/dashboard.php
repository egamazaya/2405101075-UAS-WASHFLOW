<?php
/**
 * WashFlow - Dashboard Utama
 */

require_once __DIR__ . '/../includes/auth_check.php';

if (!hasRole('admin')) {
    setFlash('danger', 'Akses ditolak: Dashboard hanya dapat diakses oleh Admin.');
    header('Location: ' . BASE_URL . 'pages/transaksi.php');
    exit;
}

$pageTitle = 'Dashboard Ringkasan Usaha';
$pdo = getDBConnection();
$today = date('Y-m-d');
$stmtRev = $pdo->prepare("
    SELECT COALESCE(SUM(p.jumlah_bayar), 0) AS total_pendapatan 
    FROM pembayaran p
    JOIN transaksi t ON p.id_transaksi = t.id_transaksi
    WHERE DATE(p.waktu_bayar) = ? AND t.status_pembayaran = 'Dibayar'
");
$stmtRev->execute([$today]);
$pendapatanHariIni = (float)$stmtRev->fetchColumn();

// 2. Jumlah Kendaraan Masuk Hari Ini
$stmtIn = $pdo->prepare("
    SELECT COUNT(*) 
    FROM transaksi 
    WHERE DATE(waktu_masuk) = ? AND status_pembayaran != 'Dibatalkan'
");
$stmtIn->execute([$today]);
$kendaraanMasukHariIni = (int)$stmtIn->fetchColumn();

// 3. Jumlah Antrean Aktif (Menunggu atau Sedang Dicuci)
$stmtActive = $pdo->query("
    SELECT COUNT(*) 
    FROM transaksi 
    WHERE status_pencucian IN ('Menunggu', 'Dicuci') 
      AND status_pembayaran != 'Dibatalkan'
");
$antreanAktif = (int)$stmtActive->fetchColumn();

// 4. Jumlah Kendaraan yang Sudah Selesai Hari Ini
$stmtDone = $pdo->prepare("
    SELECT COUNT(*) 
    FROM transaksi 
    WHERE status_pencucian = 'Selesai' 
      AND DATE(waktu_masuk) = ?
      AND status_pembayaran != 'Dibatalkan'
");
$stmtDone->execute([$today]);
$selesaiHariIni = (int)$stmtDone->fetchColumn();

// 5. Data Grafik Pendapatan 7 Hari Terakhir
$grafikHari = [];
$grafikPendapatan = [];

for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));
    $label = date('d M', strtotime($tgl));
    $grafikHari[] = $label;

    $stmtHarian = $pdo->prepare("
        SELECT COALESCE(SUM(p.jumlah_bayar), 0)
        FROM pembayaran p
        JOIN transaksi t ON p.id_transaksi = t.id_transaksi
        WHERE DATE(p.waktu_bayar) = ? AND t.status_pembayaran = 'Dibayar'
    ");
    $stmtHarian->execute([$tgl]);
    $grafikPendapatan[] = (float)$stmtHarian->fetchColumn();
}

// 6. Data Grafik Paket Layanan Paling Laris (Top 5)
$stmtLaris = $pdo->query("
    SELECT 
        dt.nama_layanan, 
        COUNT(dt.id_detail) AS total_order,
        SUM(dt.subtotal) AS total_omzet
    FROM detail_transaksi dt
    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
    WHERE t.status_pembayaran = 'Dibayar'
    GROUP BY dt.id_layanan, dt.nama_layanan
    ORDER BY total_order DESC
    LIMIT 5
");
$paketLaris = $stmtLaris->fetchAll();

$paketLabels = [];
$paketCounts = [];
foreach ($paketLaris as $p) {
    $paketLabels[] = $p['nama_layanan'];
    $paketCounts[] = (int)$p['total_order'];
}

// 7. Rekap Pekerjaan Masing-masing Pencuci Hari Ini & Total
$stmtPencuci = $pdo->query("
    SELECT 
        u.id_user,
        u.nama_lengkap,
        u.status,
        -- Sedang Dikerjakan Saat Ini
        (
            SELECT COUNT(*) 
            FROM penugasan_pencuci pp
            JOIN transaksi t ON pp.id_transaksi = t.id_transaksi
            WHERE pp.id_pencuci = u.id_user 
              AND t.status_pencucian = 'Dicuci'
              AND t.status_pembayaran != 'Dibatalkan'
        ) AS sedang_mencuci,
        -- Selesai Hari Ini
        (
            SELECT COUNT(*) 
            FROM penugasan_pencuci pp
            JOIN transaksi t ON pp.id_transaksi = t.id_transaksi
            WHERE pp.id_pencuci = u.id_user 
              AND t.status_pencucian = 'Selesai'
              AND DATE(t.waktu_masuk) = CURDATE()
              AND t.status_pembayaran != 'Dibatalkan'
        ) AS selesai_hari_ini,
        -- Total Selesai Sepanjang Waktu
        (
            SELECT COUNT(*) 
            FROM penugasan_pencuci pp
            JOIN transaksi t ON pp.id_transaksi = t.id_transaksi
            WHERE pp.id_pencuci = u.id_user 
              AND t.status_pencucian = 'Selesai'
        ) AS total_selesai
    FROM users u
    WHERE u.role = 'pencuci'
    ORDER BY selesai_hari_ini DESC, u.nama_lengkap ASC
");
$rekapPencuci = $stmtPencuci->fetchAll();

// 8. Antrean Terkini (Maksimal 6 data)
$stmtAntrean = $pdo->query("
    SELECT 
        t.id_transaksi,
        t.kode_antrean,
        t.kode_transaksi,
        t.waktu_masuk,
        t.status_pencucian,
        t.status_pembayaran,
        t.total_bayar,
        p.nama_pelanggan,
        k.plat_nomor,
        k.jenis_kendaraan,
        k.merek,
        k.model,
        dt.nama_layanan,
        u.nama_lengkap AS nama_pencuci
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    LEFT JOIN penugasan_pencuci pp ON t.id_transaksi = pp.id_transaksi
    LEFT JOIN users u ON pp.id_pencuci = u.id_user
    WHERE DATE(t.waktu_masuk) = CURDATE()
    ORDER BY 
        CASE t.status_pencucian
            WHEN 'Menunggu' THEN 1
            WHEN 'Dicuci' THEN 2
            WHEN 'Selesai' THEN 3
            ELSE 4
        END,
        t.id_transaksi DESC
    LIMIT 6
");
$antreanTerkini = $stmtAntrean->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content">
        <!-- Header Page -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">Dashboard Ikhtisar</h3>
                <p class="text-muted small mb-0">Pantauan operasional antrean, performa pencucian, dan omzet hari ini.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>pages/registrasi.php" class="btn btn-primary-wf">
                    <i class="bi bi-plus-circle-fill"></i> Tambah Kendaraan
                </a>
                <a href="<?= BASE_URL ?>pages/antrean.php" class="btn btn-outline-secondary">
                    <i class="bi bi-list-task"></i> Board Antrean
                </a>
            </div>
        </div>

        <?= renderFlashAlert() ?>

        <!-- 4 Summary Stat Cards -->
        <div class="row g-3 mb-4">
            <!-- Pendapatan Hari Ini -->
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card stat-green">
                    <div class="stat-info">
                        <p>Pendapatan Hari Ini</p>
                        <h3><?= formatRupiah($pendapatanHariIni) ?></h3>
                        <div class="small text-success mt-1">
                            <i class="bi bi-calendar-check me-1"></i><?= date('d M Y') ?>
                        </div>
                    </div>
                    <div class="stat-icon icon-green">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>

            <!-- Kendaraan Masuk Hari Ini -->
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card stat-blue">
                    <div class="stat-info">
                        <p>Kendaraan Masuk</p>
                        <h3><?= number_format($kendaraanMasukHariIni) ?> <span class="fs-6 fw-normal text-muted">unit</span></h3>
                        <div class="small text-muted mt-1">
                            <i class="bi bi-arrow-down-left-circle me-1"></i>Total check-in hari ini
                        </div>
                    </div>
                    <div class="stat-icon icon-blue">
                        <i class="bi bi-car-front-fill"></i>
                    </div>
                </div>
            </div>

            <!-- Antrean Aktif -->
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card stat-amber">
                    <div class="stat-info">
                        <p>Antrean Aktif</p>
                        <h3><?= number_format($antreanAktif) ?> <span class="fs-6 fw-normal text-muted">unit</span></h3>
                        <div class="small text-warning mt-1">
                            <i class="bi bi-hourglass-split me-1"></i>Menunggu & Dicuci
                        </div>
                    </div>
                    <div class="stat-icon icon-amber">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
            </div>

            <!-- Selesai Dicuci Hari Ini -->
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card stat-navy">
                    <div class="stat-info">
                        <p>Selesai Dicuci</p>
                        <h3><?= number_format($selesaiHariIni) ?> <span class="fs-6 fw-normal text-muted">unit</span></h3>
                        <div class="small text-primary mt-1">
                            <i class="bi bi-check2-circle me-1"></i>Siap diambil / dibayar
                        </div>
                    </div>
                    <div class="stat-icon icon-navy">
                        <i class="bi bi-patch-check-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2 Chart Cards -->
        <div class="row g-4 mb-4">
            <!-- Chart 1: Pendapatan 7 Hari Terakhir -->
            <div class="col-lg-8">
                <div class="card-wf h-100">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-graph-up text-primary"></i> Tren Pendapatan 7 Hari Terakhir
                        </h5>
                        <span class="badge bg-light text-dark border">Omzet Lunas</span>
                    </div>
                    <div class="card-body">
                        <canvas id="chartPendapatan" height="110"></canvas>
                    </div>
                </div>
            </div>

            <!-- Chart 2: Paket Terlaris -->
            <div class="col-lg-4">
                <div class="card-wf h-100">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-pie-chart text-info"></i> Paket Paling Laris
                        </h5>
                        <span class="badge bg-light text-dark border">Top 5</span>
                    </div>
                    <div class="card-body d-flex flex-column align-items-center justify-content-center">
                        <?php if (empty($paketLabels)): ?>
                            <div class="text-center text-muted py-4">Belum ada transaksi layanan lunas</div>
                        <?php else: ?>
                            <div style="max-width: 250px; width: 100%;">
                                <canvas id="chartPaket"></canvas>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Rekap Beban Kerja Pencuci -->
            <div class="col-lg-5">
                <div class="card-wf h-100">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-people-fill text-primary"></i> Rekap Pekerjaan Pencuci
                        </h5>
                        <span class="badge bg-light text-muted border">Karyawan Cuci</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-wf mb-0">
                                <thead>
                                    <tr>
                                        <th>Nama Petugas</th>
                                        <th class="text-center">Sedang Cuci</th>
                                        <th class="text-center">Selesai Hari Ini</th>
                                        <th class="text-center">Total Riwayat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($rekapPencuci)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">Belum ada data pencuci terdaftar</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($rekapPencuci as $was): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($was['nama_lengkap']) ?></div>
                                                    <span class="badge bg-success-subtle text-success border border-success small" style="font-size: 0.7rem;">Aktif</span>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($was['sedang_mencuci'] > 0): ?>
                                                        <span class="badge bg-warning text-dark"><i class="bi bi-water me-1"></i><?= $was['sedang_mencuci'] ?> unit</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-light text-muted border">0</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <span class="fw-bold text-success"><?= $was['selesai_hari_ini'] ?> unit</span>
                                                </td>
                                                <td class="text-center text-muted">
                                                    <?= $was['total_selesai'] ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Antrean Terkini Hari Ini -->
            <div class="col-lg-7">
                <div class="card-wf h-100">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-list-stars text-primary"></i> Antrean Terkini Hari Ini
                        </h5>
                        <a href="<?= BASE_URL ?>pages/antrean.php" class="btn btn-sm btn-outline-primary">
                            Lihat Semua Antrean <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-wf mb-0">
                                <thead>
                                    <tr>
                                        <th>Antrean</th>
                                        <th>Kendaraan</th>
                                        <th>Layanan</th>
                                        <th>Pencuci</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($antreanTerkini)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">Belum ada antrean kendaraan hari ini</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($antreanTerkini as $ant): ?>
                                            <tr>
                                                <td>
                                                    <span class="badge bg-primary px-2 py-1"><?= htmlspecialchars($ant['kode_antrean']) ?></span>
                                                    <div class="text-muted small mt-1"><?= date('H:i', strtotime($ant['waktu_masuk'])) ?> WIB</div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-dark plate-badge small"><?= htmlspecialchars($ant['plat_nomor']) ?></span>
                                                    <div class="small text-muted mt-1"><?= htmlspecialchars($ant['merek'] . ' ' . $ant['model']) ?> (<?= htmlspecialchars($ant['nama_pelanggan']) ?>)</div>
                                                </td>
                                                <td>
                                                    <div class="small fw-semibold"><?= htmlspecialchars($ant['nama_layanan'] ?? '-') ?></div>
                                                </td>
                                                <td>
                                                    <span class="small"><?= htmlspecialchars($ant['nama_pencuci'] ?? '-') ?></span>
                                                </td>
                                                <td>
                                                    <?= getStatusPencucianBadge($ant['status_pencucian']) ?>
                                                    <div class="mt-1"><?= getStatusPembayaranBadge($ant['status_pembayaran']) ?></div>
                                                </td>
                                                <td>
                                                    <?php if ($ant['status_pembayaran'] === 'Belum Lunas'): ?>
                                                        <a href="<?= BASE_URL ?>pages/pembayaran.php?id=<?= $ant['id_transaksi'] ?>" class="btn btn-sm btn-success py-1 px-2" title="Bayar Kasir">
                                                            <i class="bi bi-cash-coin"></i> Bayar
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="<?= BASE_URL ?>pages/nota.php?id=<?= $ant['id_transaksi'] ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Cetak Nota">
                                                            <i class="bi bi-printer"></i> Nota
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <!-- Script Chart.js Dashboard -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Chart 1: Pendapatan 7 Hari
        const ctxPendapatan = document.getElementById('chartPendapatan');
        if (ctxPendapatan) {
            new Chart(ctxPendapatan, {
                type: 'line',
                data: {
                    labels: <?= json_encode($grafikHari) ?>,
                    datasets: [{
                        label: 'Pendapatan (Rp)',
                        data: <?= json_encode($grafikPendapatan) ?>,
                        borderColor: '#0284c7',
                        backgroundColor: 'rgba(2, 132, 199, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: '#0f2b48',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return ' ' + formatRupiahJs(context.parsed.y);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + (value / 1000) + 'k';
                                }
                            },
                            grid: { color: '#f1f5f9' }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // Chart 2: Paket Paling Laris
        const ctxPaket = document.getElementById('chartPaket');
        if (ctxPaket) {
            new Chart(ctxPaket, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($paketLabels) ?>,
                    datasets: [{
                        data: <?= json_encode($paketCounts) ?>,
                        backgroundColor: ['#0284c7', '#0ea5e9', '#38bdf8', '#7dd3fc', '#bae6fd'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                font: { size: 11 }
                            }
                        }
                    }
                }
            });
        }
    });
    </script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
