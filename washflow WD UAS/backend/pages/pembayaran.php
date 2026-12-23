<?php
/**
 * WashFlow - Pembayaran & POS Kasir
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole(['admin', 'kasir'], BASE_URL . 'login.php');

$pageTitle = 'Kasir & Pembayaran Transaksi';
$pdo = getDBConnection();
$currentUser = currentUser();
$errorMsg = '';

// Ambil aturan poin loyalty dari tabel pengaturan
$poinPerKelipatan = (float)getPengaturan($pdo, 'poin_per_kelipatan', 10000);
$nilaiTukarPoin = (float)getPengaturan($pdo, 'nilai_tukar_poin', 1000);
$minimalBelanjaPoin = (float)getPengaturan($pdo, 'minimal_belanja_poin', 30000);

$idTransaksi = (int)($_GET['id'] ?? 0);
$transaksi = null;
$detailLayanan = [];

// Proses Penyelesaian Pembayaran (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'proses_bayar') {
    validateCsrf();

    $idTransaksi = (int)($_POST['id_transaksi'] ?? 0);
    $metode = $_POST['metode_pembayaran'] ?? 'Tunai';
    $diskon = max(0, (float)($_POST['diskon'] ?? 0));
    $poinDigunakan = max(0, (int)($_POST['poin_digunakan'] ?? 0));
    $uangDiterima = max(0, (float)($_POST['uang_diterima'] ?? 0));
    $catatanBayar = trim($_POST['catatan_bayar'] ?? '');

    try {
        $pdo->beginTransaction();

        // 1. Kunci dan Periksa Transaksi untuk Mencegah Pembayaran Ganda
        $stmtLock = $pdo->prepare("
            SELECT t.*, p.poin_member, p.nama_pelanggan 
            FROM transaksi t
            JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
            WHERE t.id_transaksi = ? 
            FOR UPDATE
        ");
        $stmtLock->execute([$idTransaksi]);
        $trx = $stmtLock->fetch();

        if (!$trx) {
            throw new Exception("Data transaksi tidak ditemukan.");
        }

        if ($trx['status_pembayaran'] === 'Dibayar') {
            throw new Exception("Transaksi ini SUDAH LUNAS sebelumnya. Pembayaran ganda dicegah oleh sistem.");
        }

        if ($trx['status_pembayaran'] === 'Dibatalkan') {
            throw new Exception("Transaksi ini telah dibatalkan dan tidak dapat diproses pembayarannya.");
        }

        // 2. Hitung Ulang Nominal di Backend (Keamanan & Integritas)
        $subtotal = (float)$trx['total_biaya'];
        $saldoPoinTersedia = (int)$trx['poin_member'];

        if ($poinDigunakan > $saldoPoinTersedia) {
            throw new Exception("Poin yang digunakan ({$poinDigunakan}) melebihi saldo poin pelanggan ({$saldoPoinTersedia}).");
        }

        $diskonPoin = $poinDigunakan * $nilaiTukarPoin;
        $totalBayar = max(0, $subtotal - $diskon - $diskonPoin);

        // Validasi Uang Diterima jika metode Tunai
        if ($metode === 'Tunai') {
            if ($uangDiterima < $totalBayar) {
                throw new Exception("Jumlah uang tunai yang diterima kurang dari total tagihan.");
            }
            $kembalian = $uangDiterima - $totalBayar;
        } else {
            $uangDiterima = $totalBayar;
            $kembalian = 0.00;
        }

        // 3. Hitung Poin Loyalty Baru yang Didapat Pelanggan
        $poinDidapat = 0;
        if ($totalBayar >= $minimalBelanjaPoin && $poinPerKelipatan > 0) {
            $poinDidapat = (int)floor($totalBayar / $poinPerKelipatan);
        }

        // 4. Generate Nomor Invoice Unik
        $nomorInvoice = generateNomorInvoice($pdo);

        // 5. Simpan ke Tabel Pembayaran
        $stmtBayar = $pdo->prepare("
            INSERT INTO pembayaran (
                id_transaksi, nomor_invoice, metode_pembayaran, jumlah_bayar,
                uang_diterima, kembalian, waktu_bayar, id_kasir, catatan
            ) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?)
        ");
        $stmtBayar->execute([
            $idTransaksi,
            $nomorInvoice,
            $metode,
            $totalBayar,
            $uangDiterima,
            $kembalian,
            $currentUser['id_user'],
            $catatanBayar
        ]);

        // 6. Kelola Poin Member: Potong Poin jika digunakan
        $saldoAwalPoin = $saldoPoinTersedia;
        $saldoPoinSekarang = $saldoAwalPoin;

        if ($poinDigunakan > 0) {
            $saldoSesudahPotong = $saldoPoinSekarang - $poinDigunakan;
            $stmtHistPotong = $pdo->prepare("
                INSERT INTO riwayat_poin (id_pelanggan, id_transaksi, jenis, jumlah_poin, saldo_sebelum, saldo_sesudah, keterangan)
                VALUES (?, ?, 'keluar', ?, ?, ?, ?)
            ");
            $stmtHistPotong->execute([
                $trx['id_pelanggan'],
                $idTransaksi,
                $poinDigunakan,
                $saldoPoinSekarang,
                $saldoSesudahPotong,
                "Tukar {$poinDigunakan} poin untuk diskon {$nomorInvoice}"
            ]);
            $saldoPoinSekarang = $saldoSesudahPotong;
        }

        // Tambah Poin Baru yang Didapat
        if ($poinDidapat > 0) {
            $saldoSesudahTambah = $saldoPoinSekarang + $poinDidapat;
            $stmtHistTambah = $pdo->prepare("
                INSERT INTO riwayat_poin (id_pelanggan, id_transaksi, jenis, jumlah_poin, saldo_sebelum, saldo_sesudah, keterangan)
                VALUES (?, ?, 'masuk', ?, ?, ?, ?)
            ");
            $stmtHistTambah->execute([
                $trx['id_pelanggan'],
                $idTransaksi,
                $poinDidapat,
                $saldoPoinSekarang,
                $saldoSesudahTambah,
                "Poin transaksi {$trx['kode_transaksi']} ({$nomorInvoice})"
            ]);
            $saldoPoinSekarang = $saldoSesudahTambah;
        }

        // Update Saldo Poin Pelanggan di Tabel Pelanggan
        $stmtUpPel = $pdo->prepare("UPDATE pelanggan SET poin_member = ? WHERE id_pelanggan = ?");
        $stmtUpPel->execute([$saldoPoinSekarang, $trx['id_pelanggan']]);

        // 7. Update Status Transaksi Menjadi 'Dibayar'
        $stmtUpTrx = $pdo->prepare("
            UPDATE transaksi 
            SET status_pembayaran = 'Dibayar',
                diskon = ?,
                poin_digunakan = ?,
                diskon_poin = ?,
                total_bayar = ?,
                poin_didapat = ?,
                id_kasir = ?
            WHERE id_transaksi = ?
        ");
        $stmtUpTrx->execute([
            $diskon,
            $poinDigunakan,
            $diskonPoin,
            $totalBayar,
            $poinDidapat,
            $currentUser['id_user'],
            $idTransaksi
        ]);

        // Jika opsi langsung cuci diaktifkan, ubah status pencucian ke 'Dicuci'
        $langsungCuci = isset($_POST['langsung_cuci']) && $_POST['langsung_cuci'] == '1';
        if ($langsungCuci && $trx['status_pencucian'] === 'Menunggu') {
            $stmtMulai = $pdo->prepare("UPDATE transaksi SET status_pencucian = 'Dicuci', waktu_mulai = NOW() WHERE id_transaksi = ?");
            $stmtMulai->execute([$idTransaksi]);
        }

        // 8. Log Aktivitas Kasir
        logAktivitas($pdo, $currentUser['id_user'], 'Pembayaran Sukses', "Menerima pembayaran {$nomorInvoice} ({$metode}) total " . formatRupiah($totalBayar));

        $pdo->commit();

        setFlash('success', "Pembayaran berhasil disimpan! Invoice: {$nomorInvoice}");
        header('Location: ' . BASE_URL . 'pages/nota.php?id=' . $idTransaksi);
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $errorMsg = $e->getMessage();
    }
}

// Jika ada ID transaksi, ambil rincian transaksi
if ($idTransaksi > 0) {
    $stmtTrx = $pdo->prepare("
        SELECT 
            t.*,
            p.nama_pelanggan,
            p.no_telepon,
            p.poin_member,
            k.plat_nomor,
            k.jenis_kendaraan,
            k.merek,
            k.model,
            u.nama_lengkap AS nama_pencuci
        FROM transaksi t
        JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
        JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
        LEFT JOIN penugasan_pencuci pp ON t.id_transaksi = pp.id_transaksi
        LEFT JOIN users u ON pp.id_pencuci = u.id_user
        WHERE t.id_transaksi = ?
    ");
    $stmtTrx->execute([$idTransaksi]);
    $transaksi = $stmtTrx->fetch();

    if ($transaksi) {
        $stmtDetail = $pdo->prepare("SELECT * FROM detail_transaksi WHERE id_transaksi = ?");
        $stmtDetail->execute([$idTransaksi]);
        $detailLayanan = $stmtDetail->fetchAll();
    }
}

// Ambil daftar transaksi yang belum dibayar untuk pilihan kasir
$unpaidList = $pdo->query("
    SELECT 
        t.id_transaksi,
        t.kode_antrean,
        t.kode_transaksi,
        t.waktu_masuk,
        t.total_biaya,
        t.status_pencucian,
        p.nama_pelanggan,
        k.plat_nomor,
        k.merek,
        k.model
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
    WHERE t.status_pembayaran = 'Belum Lunas'
    ORDER BY t.id_transaksi DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content" class="w-100">
        <div class="container-fluid px-0">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Kasir & Pembayaran</h3>
                    <p class="text-muted small mb-0">Penyelesaian transaksi, diskon loyalty poin, dan pencetakan nota.</p>
                </div>
                <div>
                    <a href="<?= BASE_URL ?>pages/antrean.php" class="btn btn-outline-secondary">
                        <i class="bi bi-list-task me-1"></i> Lihat Antrean
                    </a>
                </div>
            </div>

            <?= renderFlashAlert() ?>

            <?php if (!empty($errorMsg)): ?>
                <div class="alert alert-danger d-flex align-items-center" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i>
                    <div><?= htmlspecialchars($errorMsg) ?></div>
                </div>
            <?php endif; ?>

            <!-- Jika Transaksi Sudah Lunas, Cegah Pembayaran Ulang -->
            <?php if ($transaksi && $transaksi['status_pembayaran'] === 'Dibayar'): ?>
                <div class="alert alert-success d-flex align-items-center shadow-sm p-4 mb-4 rounded-3" role="alert">
                    <i class="bi bi-check-circle-fill fs-1 me-3 text-success"></i>
                    <div>
                        <h5 class="alert-heading fw-bold mb-1">Transaksi Sudah Lunas!</h5>
                        <p class="mb-2">Transaksi untuk kendaraan <strong><?= htmlspecialchars($transaksi['plat_nomor']) ?></strong> (Antrean: <?= htmlspecialchars($transaksi['kode_antrean']) ?>) telah selesai dibayar.</p>
                        <a href="<?= BASE_URL ?>pages/nota.php?id=<?= $transaksi['id_transaksi'] ?>" class="btn btn-sm btn-success">
                            <i class="bi bi-printer me-1"></i> Buka & Cetak Nota Transaksi
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Kolom Kiri: Pilih Antrean atau Rincian Tagihan -->
                <div class="<?= ($transaksi && $transaksi['status_pembayaran'] !== 'Dibayar') ? 'col-lg-7' : 'col-12' ?>">
                    <?php if (!$transaksi || $transaksi['status_pembayaran'] === 'Dibayar'): ?>
                        <!-- List Antrean Belum Lunas -->
                        <div class="card-wf">
                            <div class="card-header">
                                <h5 class="card-title">
                                    <i class="bi bi-wallet2 text-primary"></i> Pilih Antrean untuk Dibayar (<?= count($unpaidList) ?> unit)
                                </h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-wf mb-0">
                                        <thead>
                                            <tr>
                                                <th>Antrean</th>
                                                <th>Plat Nomor</th>
                                                <th>Pelanggan</th>
                                                <th>Total Tagihan</th>
                                                <th>Status Cuci</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($unpaidList)): ?>
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted py-5">
                                                        <i class="bi bi-check-all fs-1 text-success d-block mb-2"></i>
                                                        Luar biasa! Semua antrean kendaraan saat ini telah lunas dibayar.
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($unpaidList as $unp): ?>
                                                    <tr>
                                                        <td>
                                                            <span class="badge bg-primary px-2 py-1"><?= htmlspecialchars($unp['kode_antrean']) ?></span>
                                                        </td>
                                                        <td>
                                                            <span class="plate-badge small"><?= htmlspecialchars($unp['plat_nomor']) ?></span>
                                                        </td>
                                                        <td>
                                                            <div class="fw-semibold text-dark small"><?= htmlspecialchars($unp['nama_pelanggan']) ?></div>
                                                            <div class="text-muted text-xs"><?= htmlspecialchars($unp['merek'] . ' ' . $unp['model']) ?></div>
                                                        </td>
                                                        <td>
                                                            <span class="fw-bold text-dark"><?= formatRupiah($unp['total_biaya']) ?></span>
                                                        </td>
                                                        <td>
                                                            <?= getStatusPencucianBadge($unp['status_pencucian']) ?>
                                                        </td>
                                                        <td>
                                                            <a href="pembayaran.php?id=<?= $unp['id_transaksi'] ?>" class="btn btn-sm btn-accent-wf py-1 px-3">
                                                                <i class="bi bi-cash me-1"></i> Proses Bayar
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    <?php else: ?>

                        <!-- Rincian Kendaraan & Layanan yang Dipilih -->
                        <div class="card-wf mb-4">
                            <div class="card-header bg-light">
                                <h5 class="card-title">
                                    <i class="bi bi-receipt text-primary"></i> Rincian Tagihan Antrean
                                </h5>
                                <a href="pembayaran.php" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-arrow-left"></i> Ganti Transaksi
                                </a>
                            </div>
                            <div class="card-body">
                                <div class="row g-3 p-3 bg-light rounded-3 mb-4">
                                    <div class="col-sm-6">
                                        <div class="text-muted small">Nomor Antrean:</div>
                                        <span class="badge bg-primary fs-6 px-3 py-1"><?= htmlspecialchars($transaksi['kode_antrean']) ?></span>
                                        <div class="text-muted text-xs mt-1">Kode: <?= htmlspecialchars($transaksi['kode_transaksi']) ?></div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="text-muted small">Plat & Unit Kendaraan:</div>
                                        <span class="plate-badge small"><?= htmlspecialchars($transaksi['plat_nomor']) ?></span>
                                        <div class="small fw-semibold text-dark mt-1">
                                            <?= htmlspecialchars($transaksi['merek'] . ' ' . $transaksi['model']) ?> (<?= htmlspecialchars($transaksi['jenis_kendaraan']) ?>)
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="text-muted small">Nama Pelanggan:</div>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($transaksi['nama_pelanggan']) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($transaksi['no_telepon']) ?></div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="text-muted small">Saldo Poin Member:</div>
                                        <div class="fw-bold text-success fs-5">
                                            <i class="bi bi-gift-fill me-1"></i><?= number_format($transaksi['poin_member']) ?> Poin
                                        </div>
                                        <div class="text-xs text-muted">1 Poin = <?= formatRupiah($nilaiTukarPoin) ?> diskon</div>
                                    </div>
                                </div>

                                <h6 class="fw-bold text-dark mb-2">Item Layanan yang Diberikan:</h6>
                                <table class="table table-bordered mb-0">
                                    <thead class="table-light small">
                                        <tr>
                                            <th>Nama Paket Layanan</th>
                                            <th class="text-center" style="width: 80px;">Qty</th>
                                            <th class="text-end" style="width: 140px;">Harga</th>
                                            <th class="text-end" style="width: 140px;">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($detailLayanan as $det): ?>
                                            <tr>
                                                <td class="fw-semibold"><?= htmlspecialchars($det['nama_layanan']) ?></td>
                                                <td class="text-center"><?= $det['jumlah'] ?></td>
                                                <td class="text-end"><?= formatRupiah($det['harga']) ?></td>
                                                <td class="text-end fw-bold"><?= formatRupiah($det['subtotal']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <th colspan="3" class="text-end">Subtotal Tagihan:</th>
                                            <th class="text-end fs-6 text-primary"><?= formatRupiah($transaksi['total_biaya']) ?></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                    <?php endif; ?>
                </div>

                <!-- Kolom Kanan: Form Pembayaran Kasir -->
                <?php if ($transaksi && $transaksi['status_pembayaran'] !== 'Dibayar'): ?>
                    <div class="col-lg-5">
                        <div class="card-wf">
                            <div class="card-header bg-primary text-white" style="background: linear-gradient(135deg, #0a192f 0%, #0f2b48 100%) !important;">
                                <h5 class="card-title text-white">
                                    <i class="bi bi-credit-card-2-front text-info"></i> Form Pembayaran Kasir
                                </h5>
                            </div>
                            <div class="card-body">
                                <form action="pembayaran.php?id=<?= $transaksi['id_transaksi'] ?>" method="POST" id="formBayar">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="proses_bayar">
                                    <input type="hidden" name="id_transaksi" value="<?= $transaksi['id_transaksi'] ?>">

                                    <input type="hidden" id="subtotalVal" value="<?= (float)$transaksi['total_biaya'] ?>">
                                    <input type="hidden" id="nilaiPerPoin" value="<?= $nilaiTukarPoin ?>">
                                    <input type="hidden" id="maxPoin" value="<?= (int)$transaksi['poin_member'] ?>">

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold text-muted">Metode Pembayaran *</label>
                                        <div class="row g-2">
                                            <div class="col-4">
                                                <input type="radio" class="btn-check" name="metode_pembayaran" id="metodeTunai" value="Tunai" checked onchange="toggleMetode()">
                                                <label class="btn btn-outline-primary w-100 py-2 small fw-semibold" for="metodeTunai">
                                                    <i class="bi bi-cash d-block fs-5"></i> Tunai
                                                </label>
                                            </div>
                                            <div class="col-4">
                                                <input type="radio" class="btn-check" name="metode_pembayaran" id="metodeQris" value="QRIS" onchange="toggleMetode()">
                                                <label class="btn btn-outline-primary w-100 py-2 small fw-semibold" for="metodeQris">
                                                    <i class="bi bi-qr-code-scan d-block fs-5"></i> QRIS
                                                </label>
                                            </div>
                                            <div class="col-4">
                                                <input type="radio" class="btn-check" name="metode_pembayaran" id="metodeTransfer" value="Transfer" onchange="toggleMetode()">
                                                <label class="btn btn-outline-primary w-100 py-2 small fw-semibold" for="metodeTransfer">
                                                    <i class="bi bi-bank d-block fs-5"></i> Transfer
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if ($transaksi['poin_member'] > 0): ?>
                                        <div class="border rounded p-3 bg-light mb-3">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <label class="form-label small fw-bold text-success mb-0">
                                                    <i class="bi bi-gift-fill me-1"></i> Tukar Poin Member
                                                </label>
                                                <span class="badge bg-success small"><?= $transaksi['poin_member'] ?> Poin</span>
                                            </div>
                                            <div class="input-group input-group-sm mt-2">
                                                <input type="number" name="poin_digunakan" id="poin_digunakan" class="form-control" min="0" max="<?= $transaksi['poin_member'] ?>" value="0" oninput="hitungTotalKasir()">
                                                <span class="input-group-text bg-white">Poin</span>
                                            </div>
                                            <div class="text-xs text-muted mt-1" id="infoDiskonPoin">Diskon poin: Rp 0</div>
                                        </div>
                                    <?php else: ?>
                                        <input type="hidden" name="poin_digunakan" id="poin_digunakan" value="0">
                                    <?php endif; ?>

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold text-muted">Diskon Tambahan (Rp)</label>
                                        <input type="number" name="diskon" id="diskon" class="form-control" min="0" value="0" placeholder="0" oninput="hitungTotalKasir()">
                                    </div>

                                    <div class="p-3 bg-dark text-white rounded-3 mb-3 text-center">
                                        <div class="text-white text-opacity-75 small">TOTAL YANG HARUS DIBAYAR:</div>
                                        <div class="fs-2 fw-bold text-info" id="displayTotalAkhir">
                                            <?= formatRupiah($transaksi['total_biaya']) ?>
                                        </div>
                                        <input type="hidden" id="totalAkhirVal" value="<?= (float)$transaksi['total_biaya'] ?>">
                                    </div>

                                    <div id="boxTunai" class="mb-3">
                                        <label class="form-label small fw-semibold text-muted">Uang Diterima dari Pelanggan (Rp) *</label>
                                        <input type="number" name="uang_diterima" id="uang_diterima" class="form-control form-control-lg fw-bold" placeholder="Masukkan jumlah uang tunai" oninput="hitungTotalKasir()">

                                        <div class="d-flex justify-content-between align-items-center mt-2 p-2 rounded bg-light border">
                                            <span class="small fw-semibold text-muted">Kembalian:</span>
                                            <span class="fw-bold fs-5 text-success" id="displayKembalian">Rp 0</span>
                                        </div>
                                    </div>

                                    <div id="boxQris" class="mb-3 d-none text-center p-3 border rounded bg-light">
                                        <div class="small fw-semibold text-muted mb-2">Pindai QRIS Menggunakan GoPay, OVO, BCA, atau Livin:</div>
                                        <div id="qrisContainer" class="d-flex justify-content-center my-2"></div>
                                        <div class="text-xs text-success fw-bold"><i class="bi bi-shield-check me-1"></i>QRIS Dinamis WashFlow Ready</div>
                                    </div>

                                    <div id="boxTransfer" class="mb-3 d-none p-3 border rounded bg-light small">
                                        <div class="fw-bold text-dark mb-1">Rekening Tujuan Pembayaran:</div>
                                        <div><strong>BCA:</strong> 8890-1234-56 (A.n WashFlow Car Wash)</div>
                                        <div><strong>Mandiri:</strong> 137-00-9876-543</div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold text-muted">Catatan Pembayaran (Opsional)</label>
                                        <input type="text" name="catatan_bayar" class="form-control" placeholder="Contoh: No. Ref Transfer / Nama Pemilik Rekening">
                                    </div>

                                    <?php if ($transaksi['status_pencucian'] === 'Menunggu'): ?>
                                        <div class="form-check mb-3 p-2 bg-light rounded border">
                                            <input class="form-check-input ms-1" type="checkbox" name="langsung_cuci" id="langsungCuci" value="1" checked>
                                            <label class="form-check-label small fw-semibold ms-2 text-dark" for="langsungCuci">
                                                <i class="bi bi-water text-primary me-1"></i> Langsung ubah status fisik menjadi "Sedang Dicuci"
                                            </label>
                                        </div>
                                    <?php endif; ?>

                                    <button type="submit" class="btn btn-accent-wf w-100 py-3 fs-5 fw-bold" id="btnSubmitBayar">
                                        <i class="bi bi-check-circle-fill me-1"></i> Selesaikan Transaksi
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

<script>
function toggleMetode() {
    const isTunai = document.getElementById('metodeTunai').checked;
    const isQris = document.getElementById('metodeQris').checked;
    const isTransfer = document.getElementById('metodeTransfer').checked;

    document.getElementById('boxTunai').classList.toggle('d-none', !isTunai);
    document.getElementById('boxQris').classList.toggle('d-none', !isQris);
    document.getElementById('boxTransfer').classList.toggle('d-none', !isTransfer);

    if (isQris && typeof QRCode !== 'undefined') {
        const container = document.getElementById('qrisContainer');
        if (container && container.innerHTML.trim() === '') {
            new QRCode(container, {
                text: "00020101021226670016ID.WASHFLOW.QRIS0118936000020112345678520458125303360540" + document.getElementById('totalAkhirVal').value + "5802ID5912WASHFLOW6007JAKARTA",
                width: 140,
                height: 140
            });
        }
    }

    hitungTotalKasir();
}

function hitungTotalKasir() {
    const subtotal = parseFloat(document.getElementById('subtotalVal')?.value || 0);
    const diskonManual = Math.max(0, parseFloat(document.getElementById('diskon')?.value || 0));
    const poinInput = parseInt(document.getElementById('poin_digunakan')?.value || 0);
    const nilaiPerPoin = parseFloat(document.getElementById('nilaiPerPoin')?.value || 1000);
    const maxPoin = parseInt(document.getElementById('maxPoin')?.value || 0);

    let validPoin = isNaN(poinInput) ? 0 : poinInput;
    if (validPoin > maxPoin) {
        validPoin = maxPoin;
        document.getElementById('poin_digunakan').value = maxPoin;
    }
    if (validPoin < 0) validPoin = 0;

    const diskonPoin = validPoin * nilaiPerPoin;
    const infoDiskonPoin = document.getElementById('infoDiskonPoin');
    if (infoDiskonPoin) {
        infoDiskonPoin.textContent = 'Diskon poin: ' + (typeof formatRupiahJs === 'function' ? formatRupiahJs(diskonPoin) : 'Rp ' + diskonPoin.toLocaleString('id-ID'));
    }

    const totalAkhir = Math.max(0, subtotal - diskonManual - diskonPoin);
    const displayTotal = document.getElementById('displayTotalAkhir');
    const totalAkhirVal = document.getElementById('totalAkhirVal');
    if (displayTotal) {
        displayTotal.textContent = typeof formatRupiahJs === 'function' ? formatRupiahJs(totalAkhir) : 'Rp ' + totalAkhir.toLocaleString('id-ID');
    }
    if (totalAkhirVal) {
        totalAkhirVal.value = totalAkhir;
    }

    const uangDiterima = parseFloat(document.getElementById('uang_diterima')?.value || 0);
    const kembalian = Math.max(0, uangDiterima - totalAkhir);
    const displayKembalian = document.getElementById('displayKembalian');
    if (displayKembalian) {
        displayKembalian.textContent = typeof formatRupiahJs === 'function' ? formatRupiahJs(kembalian) : 'Rp ' + kembalian.toLocaleString('id-ID');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    if (document.getElementById('metodeTunai')) {
        toggleMetode();
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>