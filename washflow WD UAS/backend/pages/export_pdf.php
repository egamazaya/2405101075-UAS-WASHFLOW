<?php
/**
 * WashFlow - Tampilan Cetak / Ekspor PDF Laporan Pendapatan
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('admin');

$pdo = getDBConnection();

$tglMulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tglSelesai = $_GET['tgl_selesai'] ?? date('Y-m-d');

$namaUsaha = getPengaturan($pdo, 'nama_usaha', 'WashFlow Car & Bike Wash');
$alamatUsaha = getPengaturan($pdo, 'alamat_usaha', 'Jl. Merdeka Raya No. 88, Jakarta');
$teleponUsaha = getPengaturan($pdo, 'telepon_usaha', '0812-3456-7890');

// Ambil Transaksi Lunas
$stmt = $pdo->prepare("
    SELECT 
        pm.nomor_invoice,
        t.kode_antrean,
        pm.waktu_bayar,
        p.nama_pelanggan,
        k.plat_nomor,
        k.jenis_kendaraan,
        k.merek,
        k.model,
        dt.nama_layanan,
        pm.metode_pembayaran,
        t.total_bayar,
        u_wash.nama_lengkap AS nama_pencuci
    FROM pembayaran pm
    JOIN transaksi t ON pm.id_transaksi = t.id_transaksi
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    LEFT JOIN penugasan_pencuci pp ON t.id_transaksi = pp.id_transaksi
    LEFT JOIN users u_wash ON pp.id_pencuci = u_wash.id_user
    WHERE DATE(pm.waktu_bayar) BETWEEN ? AND ?
      AND t.status_pembayaran = 'Dibayar'
    ORDER BY pm.waktu_bayar ASC
");
$stmt->execute([$tglMulai, $tglSelesai]);
$transaksi = $stmt->fetchAll();

$totalOmzet = 0;
foreach ($transaksi as $tr) {
    $totalOmzet += (float)$tr['total_bayar'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pendapatan WashFlow (<?= $tglMulai ?> sd <?= $tglSelesai ?>)</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/print.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #ffffff;
            color: #1e293b;
            padding: 30px;
        }
        .report-header {
            border-bottom: 2px solid #0f2b48;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0 !important; }
        }
    </style>
</head>
<body>

<div class="no-print d-flex justify-content-between align-items-center mb-4 p-3 bg-light rounded border">
    <div>
        <a href="laporan.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard Laporan
        </a>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-danger btn-sm" onclick="window.print()">
            <i class="bi bi-printer-fill me-1"></i> Cetak / Simpan sebagai PDF
        </button>
    </div>
</div>

<div class="report-header d-flex justify-content-between align-items-center">
    <div>
        <h2 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($namaUsaha) ?></h2>
        <div class="text-muted small"><?= htmlspecialchars($alamatUsaha) ?> • Telp/WA: <?= htmlspecialchars($teleponUsaha) ?></div>
    </div>
    <div class="text-end">
        <div class="fw-bold fs-5 text-primary">LAPORAN PENDAPATAN</div>
        <div class="text-muted small">Periode: <?= date('d M Y', strtotime($tglMulai)) ?> s/d <?= date('d M Y', strtotime($tglSelesai)) ?></div>
    </div>
</div>

<!-- Ringkasan Singkat -->
<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="p-3 border rounded bg-light">
            <div class="text-muted small">Total Pendapatan (Lunas):</div>
            <div class="fs-4 fw-bold text-success"><?= formatRupiah($totalOmzet) ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="p-3 border rounded bg-light">
            <div class="text-muted small">Total Kendaraan Dicuci:</div>
            <div class="fs-4 fw-bold text-primary"><?= count($transaksi) ?> unit</div>
        </div>
    </div>
    <div class="col-4">
        <div class="p-3 border rounded bg-light">
            <div class="text-muted small">Rata-rata Pendapatan per Unit:</div>
            <div class="fs-4 fw-bold text-dark">
                <?= count($transaksi) > 0 ? formatRupiah($totalOmzet / count($transaksi)) : 'Rp 0' ?>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Laporan Print -->
<table class="table table-bordered table-sm table-print mb-4">
    <thead class="table-light">
        <tr>
            <th class="text-center" style="width: 40px;">No</th>
            <th>No. Invoice</th>
            <th>Antrean</th>
            <th>Waktu Bayar</th>
            <th>Pelanggan</th>
            <th>Plat & Merek</th>
            <th>Paket Layanan</th>
            <th>Pencuci</th>
            <th>Metode</th>
            <th class="text-end">Nominal</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($transaksi)): ?>
            <tr>
                <td colspan="10" class="text-center py-4 text-muted">Tidak ada data transaksi lunas pada rentang tanggal ini.</td>
            </tr>
        <?php else: ?>
            <?php $no = 1; foreach ($transaksi as $trx): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><?= htmlspecialchars($trx['nomor_invoice']) ?></td>
                    <td><?= htmlspecialchars($trx['kode_antrean']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($trx['waktu_bayar'])) ?></td>
                    <td><?= htmlspecialchars($trx['nama_pelanggan']) ?></td>
                    <td><strong><?= htmlspecialchars($trx['plat_nomor']) ?></strong> (<?= htmlspecialchars($trx['merek']) ?>)</td>
                    <td><?= htmlspecialchars($trx['nama_layanan']) ?></td>
                    <td><?= htmlspecialchars($trx['nama_pencuci'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($trx['metode_pembayaran']) ?></td>
                    <td class="text-end fw-bold"><?= formatRupiah($trx['total_bayar']) ?></td>
                </tr>
            <?php endforeach; ?>
            <tr class="table-light fw-bold">
                <td colspan="9" class="text-end">TOTAL KESELURUHAN OMZET:</td>
                <td class="text-end text-success fs-6"><?= formatRupiah($totalOmzet) ?></td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<!-- Bagian Tanda Tangan Laporan -->
<div class="row mt-5 pt-4">
    <div class="col-8">
        <div class="small text-muted">
            Dicetak otomatis oleh Sistem WashFlow pada tanggal <?= date('d F Y, H:i') ?> WIB.<br>
            Laporan ini sah dan dihasilkan langsung dari database pencucian kendaraan.
        </div>
    </div>
    <div class="col-4 text-center">
        <div class="small mb-5">Mengetahui,<br><strong>Pimpinan / Administrator</strong></div>
        <div class="border-bottom border-dark d-inline-block" style="width: 180px;"></div>
        <div class="small mt-1">( ............................................ )</div>
    </div>
</div>

</body>
</html>
