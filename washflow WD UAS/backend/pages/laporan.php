<?php
/**
 * WashFlow - Laporan & Analitik Pendapatan Usaha
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole(['admin'], BASE_URL . 'pages/transaksi.php');

$pageTitle = 'Laporan Pendapatan';
$pdo = getDBConnection();

// Filter Periode Tanggal (dengan validasi format YYYY-MM-DD)
$defaultMulai = date('Y-m-01');
$defaultSelesai = date('Y-m-d');
$tglMulai = $_GET['tgl_mulai'] ?? $defaultMulai;
$tglSelesai = $_GET['tgl_selesai'] ?? $defaultSelesai;

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglMulai)) {
    $tglMulai = $defaultMulai;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglSelesai)) {
    $tglSelesai = $defaultSelesai;
}
if ($tglMulai > $tglSelesai) {
    [$tglMulai, $tglSelesai] = [$tglSelesai, $tglMulai];
}

// 1. Total Pendapatan & Jumlah Kendaraan Lunas pada Periode Ini
$stmtSummary = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT t.id_transaksi) AS total_kendaraan,
        COALESCE(SUM(pm.jumlah_bayar), 0) AS total_pendapatan,
        COALESCE(SUM(t.diskon + t.diskon_poin), 0) AS total_diskon
    FROM pembayaran pm
    JOIN transaksi t ON pm.id_transaksi = t.id_transaksi
    WHERE DATE(pm.waktu_bayar) BETWEEN ? AND ? 
      AND t.status_pembayaran = 'Dibayar'
");
$stmtSummary->execute([$tglMulai, $tglSelesai]);
$summary = $stmtSummary->fetch();

$totalKendaraan = (int)($summary['total_kendaraan'] ?? 0);
$totalPendapatan = (float)($summary['total_pendapatan'] ?? 0);
$totalDiskon = (float)($summary['total_diskon'] ?? 0);

// 2. Pendapatan Berdasarkan Metode Pembayaran (Tunai, QRIS, Transfer)
$stmtMetode = $pdo->prepare("
    SELECT 
        pm.metode_pembayaran,
        COUNT(pm.id_pembayaran) AS frekuensi,
        SUM(pm.jumlah_bayar) AS total_omzet
    FROM pembayaran pm
    JOIN transaksi t ON pm.id_transaksi = t.id_transaksi
    WHERE DATE(pm.waktu_bayar) BETWEEN ? AND ? 
      AND t.status_pembayaran = 'Dibayar'
    GROUP BY pm.metode_pembayaran
    ORDER BY total_omzet DESC
");
$stmtMetode->execute([$tglMulai, $tglSelesai]);
$omzetMetode = $stmtMetode->fetchAll();

// 3. Paket Layanan Paling Laris pada Periode Ini
$stmtPaket = $pdo->prepare("
    SELECT 
        dt.nama_layanan,
        COUNT(dt.id_detail) AS total_order,
        SUM(dt.subtotal) AS total_nominal
    FROM detail_transaksi dt
    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
    JOIN pembayaran pm ON t.id_transaksi = pm.id_transaksi
    WHERE DATE(pm.waktu_bayar) BETWEEN ? AND ? 
      AND t.status_pembayaran = 'Dibayar'
    GROUP BY dt.id_layanan, dt.nama_layanan
    ORDER BY total_order DESC
");
$stmtPaket->execute([$tglMulai, $tglSelesai]);
$paketLaris = $stmtPaket->fetchAll();

// 4. Rekap Pekerjaan Pencuci pada Periode Ini
$stmtPencuci = $pdo->prepare("
    SELECT 
        u.id_user,
        u.nama_lengkap,
        COUNT(t.id_transaksi) AS total_dicuci,
        COALESCE(SUM(t.total_bayar), 0) AS nilai_kontribusi
    FROM users u
    LEFT JOIN penugasan_pencuci pp ON u.id_user = pp.id_pencuci
    LEFT JOIN transaksi t ON pp.id_transaksi = t.id_transaksi 
      AND t.status_pembayaran = 'Dibayar' 
      AND DATE(t.waktu_masuk) BETWEEN ? AND ?
    WHERE u.role = 'pencuci'
    GROUP BY u.id_user, u.nama_lengkap
    ORDER BY total_dicuci DESC
");
$stmtPencuci->execute([$tglMulai, $tglSelesai]);
$rekapPencuci = $stmtPencuci->fetchAll();

// 5. Data Grafik Pendapatan 7 Hari Terakhir
$grafikHari = [];
$grafikPendapatan = [];

for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));
    $grafikHari[] = date('d M', strtotime($tgl));

    $stmtH = $pdo->prepare("
        SELECT COALESCE(SUM(pm.jumlah_bayar), 0)
        FROM pembayaran pm
        JOIN transaksi t ON pm.id_transaksi = t.id_transaksi
        WHERE DATE(pm.waktu_bayar) = ? AND t.status_pembayaran = 'Dibayar'
    ");
    $stmtH->execute([$tgl]);
    $grafikPendapatan[] = (float)$stmtH->fetchColumn();
}

// 6. Rincian Transaksi Lengkap untuk Ditampilkan di Tabel Laporan
$stmtTrx = $pdo->prepare("
    SELECT 
        t.kode_transaksi,
        t.kode_antrean,
        pm.nomor_invoice,
        pm.waktu_bayar,
        p.nama_pelanggan,
        k.plat_nomor,
        k.jenis_kendaraan,
        dt.nama_layanan,
        pm.metode_pembayaran,
        t.total_bayar,
        u.nama_lengkap AS nama_pencuci
    FROM pembayaran pm
    JOIN transaksi t ON pm.id_transaksi = t.id_transaksi
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    LEFT JOIN penugasan_pencuci pp ON t.id_transaksi = pp.id_transaksi
    LEFT JOIN users u ON pp.id_pencuci = u.id_user
    WHERE DATE(pm.waktu_bayar) BETWEEN ? AND ?
      AND t.status_pembayaran = 'Dibayar'
    ORDER BY pm.waktu_bayar DESC
");
$stmtTrx->execute([$tglMulai, $tglSelesai]);
$transaksiLunas = $stmtTrx->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">Laporan Pendapatan & Usaha</h3>
                <p class="text-muted small mb-0">Hanya menghitung transaksi lunas valid. Transaksi dibatalkan atau menunggu tidak dihitung.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="export_excel.php?tgl_mulai=<?= urlencode($tglMulai) ?>&tgl_selesai=<?= urlencode($tglSelesai) ?>" class="btn btn-success" target="_blank">
                    <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
                </a>
                <a href="export_pdf.php?tgl_mulai=<?= urlencode($tglMulai) ?>&tgl_selesai=<?= urlencode($tglSelesai) ?>" class="btn btn-danger" target="_blank">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Ekspor PDF / Print
                </a>
            </div>
        </div>

        <?= renderFlashAlert() ?>

        <!-- Filter Periode Laporan -->
        <div class="card-wf mb-4">
            <div class="card-body p-3">
                <form action="laporan.php" method="GET" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-muted">Tanggal Mulai</label>
                        <input type="date" name="tgl_mulai" class="form-control" value="<?= htmlspecialchars($tglMulai) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-muted">Tanggal Selesai</label>
                        <input type="date" name="tgl_selesai" class="form-control" value="<?= htmlspecialchars($tglSelesai) ?>" required>
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary-wf flex-fill">
                            <i class="bi bi-filter me-1"></i> Terapkan Periode
                        </button>
                        <a href="laporan.php?tgl_mulai=<?= date('Y-m-d') ?>&tgl_selesai=<?= date('Y-m-d') ?>" class="btn btn-outline-secondary">
                            Hari Ini
                        </a>
                        <a href="laporan.php?tgl_mulai=<?= date('Y-m-01') ?>&tgl_selesai=<?= date('Y-m-t') ?>" class="btn btn-outline-secondary">
                            Bulan Ini
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Metric Stat Cards Periode Terpilih -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card stat-green">
                    <div class="stat-info">
                        <p>Total Omzet Pendapatan</p>
                        <h3><?= formatRupiah($totalPendapatan) ?></h3>
                        <div class="small text-success mt-1">
                            Periode: <?= date('d M', strtotime($tglMulai)) ?> - <?= date('d M Y', strtotime($tglSelesai)) ?>
                        </div>
                    </div>
                    <div class="stat-icon icon-green">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card stat-blue">
                    <div class="stat-info">
                        <p>Total Kendaraan Dicuci & Lunas</p>
                        <h3><?= number_format($totalKendaraan) ?> <span class="fs-6 fw-normal text-muted">unit</span></h3>
                        <div class="small text-muted mt-1">
                            Rata-rata: <?= $totalKendaraan > 0 ? formatRupiah($totalPendapatan / $totalKendaraan) : 'Rp 0' ?> / unit
                        </div>
                    </div>
                    <div class="stat-icon icon-blue">
                        <i class="bi bi-car-front-fill"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card stat-amber">
                    <div class="stat-info">
                        <p>Total Diskon & Reward Diberikan</p>
                        <h3><?= formatRupiah($totalDiskon) ?></h3>
                        <div class="small text-warning mt-1">
                            Diskon promo & penukaran poin member
                        </div>
                    </div>
                    <div class="stat-icon icon-amber">
                        <i class="bi bi-tag-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2 Chart Analitik -->
        <div class="row g-4 mb-4">
            <!-- Grafik Pendapatan 7 Hari -->
            <div class="col-lg-8">
                <div class="card-wf h-100">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-graph-up text-primary"></i> Grafik Tren Omzet Harian (7 Hari Terakhir)
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="chartLaporanPendapatan" height="110"></canvas>
                    </div>
                </div>
            </div>

            <!-- Omzet Berdasarkan Metode Pembayaran -->
            <div class="col-lg-4">
                <div class="card-wf h-100">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-credit-card text-info"></i> Berdasarkan Metode Bayar
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-wf mb-0">
                                <thead>
                                    <tr>
                                        <th>Metode</th>
                                        <th class="text-center">Trx</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($omzetMetode)): ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-3">Tidak ada data</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($omzetMetode as $met): ?>
                                            <tr>
                                                <td class="fw-bold">
                                                    <i class="bi <?= match($met['metode_pembayaran']) { 'QRIS' => 'bi-qr-code-scan', 'Transfer' => 'bi-bank', default => 'bi-cash' } ?> me-1 text-primary"></i>
                                                    <?= htmlspecialchars($met['metode_pembayaran']) ?>
                                                </td>
                                                <td class="text-center"><?= $met['frekuensi'] ?>x</td>
                                                <td class="text-end fw-bold text-success"><?= formatRupiah($met['total_omzet']) ?></td>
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

        <!-- Rekap Paket Laris & Rekap Pekerjaan Pencuci -->
        <div class="row g-4 mb-4">
            <!-- Paket Paling Laris -->
            <div class="col-lg-6">
                <div class="card-wf h-100">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-award-fill text-warning"></i> Paket Layanan Terlaris Periode Ini
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-wf mb-0">
                                <thead>
                                    <tr>
                                        <th>Nama Paket</th>
                                        <th class="text-center">Jumlah Cuci</th>
                                        <th class="text-end">Total Omzet</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($paketLaris)): ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-3">Belum ada transaksi</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($paketLaris as $pl): ?>
                                            <tr>
                                                <td class="fw-semibold text-dark"><?= htmlspecialchars($pl['nama_layanan']) ?></td>
                                                <td class="text-center">
                                                    <span class="badge bg-primary px-2 py-1"><?= $pl['total_order'] ?> unit</span>
                                                </td>
                                                <td class="text-end fw-bold text-dark"><?= formatRupiah($pl['total_nominal']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rekap Kerja Pencuci -->
            <div class="col-lg-6">
                <div class="card-wf h-100">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-people-fill text-primary"></i> Rekap Pekerjaan Pencuci (Produktivitas)
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-wf mb-0">
                                <thead>
                                    <tr>
                                        <th>Petugas Pencuci</th>
                                        <th class="text-center">Kendaraan Dicuci</th>
                                        <th class="text-end">Nilai Kontribusi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($rekapPencuci)): ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-3">Belum ada data pencuci</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($rekapPencuci as $was): ?>
                                            <tr>
                                                <td class="fw-bold text-dark"><?= htmlspecialchars($was['nama_lengkap']) ?></td>
                                                <td class="text-center">
                                                    <span class="badge bg-success px-2 py-1"><?= $was['total_dicuci'] ?> unit</span>
                                                </td>
                                                <td class="text-end fw-bold text-primary"><?= formatRupiah($was['nilai_kontribusi']) ?></td>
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

        <!-- Tabel Detail Rincian Transaksi Lunas -->
        <div class="card-wf">
            <div class="card-header">
                <h5 class="card-title">
                    <i class="bi bi-receipt-cutoff text-primary"></i> Rincian Seluruh Transaksi Lunas (<?= count($transaksiLunas) ?> transaksi)
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-wf mb-0" id="tableLaporanDetail">
                        <thead>
                            <tr>
                                <th>Invoice & Antrean</th>
                                <th>Waktu Bayar</th>
                                <th>Pelanggan</th>
                                <th>Plat Nomor</th>
                                <th>Layanan</th>
                                <th>Pencuci</th>
                                <th>Metode</th>
                                <th class="text-end">Total Bayar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transaksiLunas)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Belum ada transaksi lunas pada periode ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($transaksiLunas as $tl): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($tl['nomor_invoice'] ?? $tl['kode_transaksi']) ?></div>
                                            <div class="text-xs text-muted"><?= htmlspecialchars($tl['kode_antrean']) ?></div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= date('d/m/Y', strtotime($tl['waktu_bayar'])) ?></div>
                                            <div class="text-xs text-muted"><?= date('H:i', strtotime($tl['waktu_bayar'])) ?> WIB</div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold text-dark"><?= htmlspecialchars($tl['nama_pelanggan']) ?></div>
                                        </td>
                                        <td>
                                            <span class="plate-badge small"><?= htmlspecialchars($tl['plat_nomor']) ?></span>
                                        </td>
                                        <td>
                                            <div class="small"><?= htmlspecialchars($tl['nama_layanan'] ?? '-') ?></div>
                                        </td>
                                        <td>
                                            <span class="small text-muted"><?= htmlspecialchars($tl['nama_pencuci'] ?? '-') ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($tl['metode_pembayaran']) ?></span>
                                        </td>
                                        <td class="text-end fw-bold text-success">
                                            <?= formatRupiah($tl['total_bayar']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctxLaporan = document.getElementById('chartLaporanPendapatan');
        if (ctxLaporan) {
            new Chart(ctxLaporan, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($grafikHari) ?>,
                    datasets: [{
                        label: 'Pendapatan (Rp)',
                        data: <?= json_encode($grafikPendapatan) ?>,
                        backgroundColor: '#0284c7',
                        borderRadius: 6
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
                        x: { grid: { display: false } }
                    }
                }
            });
        }
    });
    </script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>