<?php
/**
 * WashFlow - Ekspor Laporan Pendapatan ke Excel
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('admin');

$pdo = getDBConnection();

$tglMulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tglSelesai = $_GET['tgl_selesai'] ?? date('Y-m-d');

// Ambil Transaksi Lunas
$stmt = $pdo->prepare("
    SELECT 
        pm.nomor_invoice,
        t.kode_antrean,
        pm.waktu_bayar,
        p.nama_pelanggan,
        p.no_telepon,
        k.plat_nomor,
        k.jenis_kendaraan,
        k.merek,
        k.model,
        dt.nama_layanan,
        pm.metode_pembayaran,
        t.total_biaya,
        t.diskon,
        t.diskon_poin,
        t.total_bayar,
        u_kasir.nama_lengkap AS nama_kasir,
        u_wash.nama_lengkap AS nama_pencuci
    FROM pembayaran pm
    JOIN transaksi t ON pm.id_transaksi = t.id_transaksi
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    LEFT JOIN users u_kasir ON pm.id_kasir = u_kasir.id_user
    LEFT JOIN penugasan_pencuci pp ON t.id_transaksi = pp.id_transaksi
    LEFT JOIN users u_wash ON pp.id_pencuci = u_wash.id_user
    WHERE DATE(pm.waktu_bayar) BETWEEN ? AND ?
      AND t.status_pembayaran = 'Dibayar'
    ORDER BY pm.waktu_bayar ASC
");
$stmt->execute([$tglMulai, $tglSelesai]);
$rows = $stmt->fetchAll();

// Header Excel
$filename = "Laporan_WashFlow_{$tglMulai}_sd_{$tglSelesai}.xls";
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"{$filename}\"");
header("Cache-Control: max-age=0");

$totalOmzet = 0;
$totalDiskon = 0;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Pendapatan WashFlow</title>
    <style>
        body { font-family: Arial, sans-serif; }
        .header { font-size: 16pt; font-weight: bold; text-align: center; }
        .sub-header { font-size: 11pt; text-align: center; margin-bottom: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th { background-color: #0f2b48; color: #ffffff; border: 1px solid #000000; padding: 8px; text-align: center; }
        td { border: 1px solid #cccccc; padding: 6px; }
        .num { text-align: right; }
        .center { text-align: center; }
        .total-row { background-color: #e2e8f0; font-weight: bold; }
    </style>
</head>
<body>

<div class="header">LAPORAN PENDAPATAN & TRANSAKSI WASHFLOW</div>
<div class="sub-header">Periode: <?= date('d F Y', strtotime($tglMulai)) ?> s/d <?= date('d F Y', strtotime($tglSelesai)) ?></div>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>No. Invoice</th>
            <th>Kode Antrean</th>
            <th>Waktu Bayar</th>
            <th>Nama Pelanggan</th>
            <th>No. Telepon</th>
            <th>Plat Nomor</th>
            <th>Kendaraan</th>
            <th>Paket Layanan</th>
            <th>Petugas Pencuci</th>
            <th>Metode Pembayaran</th>
            <th>Subtotal</th>
            <th>Diskon</th>
            <th>Total Bayar</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)): ?>
            <tr>
                <td colspan="14" class="center">Tidak ada transaksi lunas pada periode ini.</td>
            </tr>
        <?php else: ?>
            <?php $no = 1; foreach ($rows as $r): 
                $totalOmzet += (float)$r['total_bayar'];
                $totalDiskon += (float)($r['diskon'] + $r['diskon_poin']);
            ?>
                <tr>
                    <td class="center"><?= $no++ ?></td>
                    <td><?= htmlspecialchars($r['nomor_invoice']) ?></td>
                    <td class="center"><?= htmlspecialchars($r['kode_antrean']) ?></td>
                    <td class="center"><?= date('d/m/Y H:i', strtotime($r['waktu_bayar'])) ?></td>
                    <td><?= htmlspecialchars($r['nama_pelanggan']) ?></td>
                    <td>'<?= htmlspecialchars($r['no_telepon']) ?></td>
                    <td class="center"><strong><?= htmlspecialchars($r['plat_nomor']) ?></strong></td>
                    <td><?= htmlspecialchars($r['merek'] . ' ' . $r['model']) ?> (<?= $r['jenis_kendaraan'] ?>)</td>
                    <td><?= htmlspecialchars($r['nama_layanan']) ?></td>
                    <td><?= htmlspecialchars($r['nama_pencuci'] ?? '-') ?></td>
                    <td class="center"><?= htmlspecialchars($r['metode_pembayaran']) ?></td>
                    <td class="num"><?= number_format($r['total_biaya'], 0, ',', '.') ?></td>
                    <td class="num"><?= number_format($r['diskon'] + $r['diskon_poin'], 0, ',', '.') ?></td>
                    <td class="num"><strong><?= number_format($r['total_bayar'], 0, ',', '.') ?></strong></td>
                </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td colspan="12" class="num">TOTAL KESELURUHAN:</td>
                <td class="num">Rp <?= number_format($totalDiskon, 0, ',', '.') ?></td>
                <td class="num">Rp <?= number_format($totalOmzet, 0, ',', '.') ?></td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

</body>
</html>
