<?php
/**
 * WashFlow - Detail Pelanggan, Unit Kendaraan, dan Riwayat Poin
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('admin');

$idPelanggan = (int)($_GET['id'] ?? 0);
$pdo = getDBConnection();
$currentUser = currentUser();

// Tangani Tambah Kendaraan untuk Pelanggan Ini (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_kendaraan') {
    validateCsrf();
    $plat = strtoupper(trim($_POST['plat_nomor'] ?? ''));
    $jenis = $_POST['jenis_kendaraan'] ?? 'Mobil';
    $merek = trim($_POST['merek'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $warna = trim($_POST['warna'] ?? '');

    if (!empty($plat) && !empty($merek)) {
        $stmtCek = $pdo->prepare("SELECT id_kendaraan FROM kendaraan WHERE plat_nomor = ?");
        $stmtCek->execute([$plat]);
        if ($stmtCek->fetch()) {
            setFlash('danger', "Plat nomor {$plat} sudah terdaftar dalam sistem.");
        } else {
            $stmt = $pdo->prepare("INSERT INTO kendaraan (id_pelanggan, plat_nomor, jenis_kendaraan, merek, model, warna) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$idPelanggan, $plat, $jenis, $merek, $model, $warna]);
            logAktivitas($pdo, $currentUser['id_user'], 'Tambah Kendaraan', "Menambahkan unit {$plat} untuk pelanggan ID #{$idPelanggan}");
            setFlash('success', "Kendaraan {$plat} berhasil ditambahkan!");
        }
    }
    header('Location: pelanggan_detail.php?id=' . $idPelanggan);
    exit;
}

// Ambil data pelanggan
$stmt = $pdo->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
$stmt->execute([$idPelanggan]);
$pelanggan = $stmt->fetch();

if (!$pelanggan) {
    setFlash('danger', 'Pelanggan tidak ditemukan.');
    header('Location: pelanggan.php');
    exit;
}

// Ambil kendaraan milik pelanggan ini
$stmtKen = $pdo->prepare("SELECT * FROM kendaraan WHERE id_pelanggan = ? ORDER BY id_kendaraan DESC");
$stmtKen->execute([$idPelanggan]);
$kendaraanList = $stmtKen->fetchAll();

// Ambil riwayat kunjungan / transaksi pelanggan ini
$stmtTrx = $pdo->prepare("
    SELECT 
        t.*,
        k.plat_nomor,
        k.merek,
        k.model,
        dt.nama_layanan
    FROM transaksi t
    JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    WHERE t.id_pelanggan = ?
    ORDER BY t.id_transaksi DESC
");
$stmtTrx->execute([$idPelanggan]);
$riwayatKunjungan = $stmtTrx->fetchAll();

// Ambil riwayat poin pelanggan ini
$stmtPoin = $pdo->prepare("
    SELECT * FROM riwayat_poin 
    WHERE id_pelanggan = ? 
    ORDER BY id_riwayat DESC
");
$stmtPoin->execute([$idPelanggan]);
$riwayatPoin = $stmtPoin->fetchAll();

$pageTitle = 'Detail ' . $pelanggan['nama_pelanggan'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <div>
                <a href="pelanggan.php" class="text-decoration-none small text-muted mb-1 d-inline-block">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pelanggan
                </a>
                <h3 class="fw-bold text-dark mb-0"><?= htmlspecialchars($pelanggan['nama_pelanggan']) ?></h3>
            </div>
            <div>
                <button type="button" class="btn btn-primary-wf" data-bs-toggle="modal" data-bs-target="#modalTambahUnit">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Unit Kendaraan
                </button>
            </div>
        </div>

        <?= renderFlashAlert() ?>

        <!-- Profil Singkat & Kartu Statistik Member -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card-wf h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fs-3" style="width: 54px; height: 54px;">
                                <i class="bi bi-person-fill"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($pelanggan['nama_pelanggan']) ?></h5>
                                <a href="https://wa.me/<?= cleanPhone($pelanggan['no_telepon']) ?>" target="_blank" class="text-success text-decoration-none small fw-semibold">
                                    <i class="bi bi-whatsapp me-1"></i><?= htmlspecialchars($pelanggan['no_telepon']) ?>
                                </a>
                            </div>
                        </div>
                        <div class="small text-muted mb-1">Alamat Domisili:</div>
                        <p class="small text-dark mb-0"><?= !empty($pelanggan['alamat']) ? nl2br(htmlspecialchars($pelanggan['alamat'])) : '<span class="text-muted fst-italic">Belum diisi</span>' ?></p>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card stat-green h-100">
                    <div class="stat-info">
                        <p>Saldo Poin Loyalty</p>
                        <h3><?= number_format($pelanggan['poin_member']) ?> <span class="fs-6 fw-normal text-muted">Poin</span></h3>
                        <div class="small text-success mt-1">
                            <i class="bi bi-gift-fill me-1"></i>Bisa ditukar diskon transaksi
                        </div>
                    </div>
                    <div class="stat-icon icon-green">
                        <i class="bi bi-gift-fill"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card stat-blue h-100">
                    <div class="stat-info">
                        <p>Total Riwayat Kunjungan</p>
                        <h3><?= number_format($pelanggan['total_kunjungan']) ?> <span class="fs-6 fw-normal text-muted">Kali</span></h3>
                        <div class="small text-muted mt-1">
                            <i class="bi bi-calendar3 me-1"></i>Member sejak <?= date('d M Y', strtotime($pelanggan['created_at'])) ?>
                        </div>
                    </div>
                    <div class="stat-icon icon-blue">
                        <i class="bi bi-speedometer2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Kolom Kiri: Kendaraan Terdaftar -->
            <div class="col-lg-5">
                <div class="card-wf">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-car-front text-primary"></i> Kendaraan Terdaftar (<?= count($kendaraanList) ?> unit)
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-wf mb-0">
                                <thead>
                                    <tr>
                                        <th>Plat Nomor</th>
                                        <th>Jenis & Merek</th>
                                        <th>Warna</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($kendaraanList)): ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">Belum ada kendaraan terdaftar.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($kendaraanList as $ken): ?>
                                            <tr>
                                                <td>
                                                    <span class="plate-badge small"><?= htmlspecialchars($ken['plat_nomor']) ?></span>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold small"><?= htmlspecialchars($ken['merek'] . ' ' . $ken['model']) ?></div>
                                                    <span class="badge <?= $ken['jenis_kendaraan'] === 'Mobil' ? 'bg-info text-dark' : 'bg-warning text-dark' ?>" style="font-size: 0.7rem;">
                                                        <?= htmlspecialchars($ken['jenis_kendaraan']) ?>
                                                    </span>
                                                </td>
                                                <td class="small text-muted"><?= htmlspecialchars($ken['warna'] ?? '-') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Riwayat Poin Member -->
                <div class="card-wf mt-4">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-clock-history text-success"></i> Riwayat Poin Loyalty
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
                            <table class="table table-wf mb-0 small">
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Perubahan</th>
                                        <th>Saldo</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($riwayatPoin)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">Belum ada catatan mutasi poin.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($riwayatPoin as $pt): ?>
                                            <tr>
                                                <td class="text-muted"><?= date('d/m/y H:i', strtotime($pt['created_at'])) ?></td>
                                                <td>
                                                    <?php if ($pt['jenis'] === 'masuk'): ?>
                                                        <span class="badge bg-success">+<?= $pt['jumlah_poin'] ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">-<?= $pt['jumlah_poin'] ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="fw-bold"><?= $pt['saldo_sesudah'] ?></td>
                                                <td class="text-muted"><?= htmlspecialchars($pt['keterangan']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Riwayat Transaksi Cuci -->
            <div class="col-lg-7">
                <div class="card-wf">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-card-checklist text-primary"></i> Riwayat Transaksi Cuci
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-wf mb-0">
                                <thead>
                                    <tr>
                                        <th>Antrean / Tgl</th>
                                        <th>Kendaraan</th>
                                        <th>Layanan</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($riwayatKunjungan)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-5">Belum ada riwayat transaksi.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($riwayatKunjungan as $rk): ?>
                                            <tr>
                                                <td>
                                                    <span class="badge bg-primary px-2 py-1"><?= htmlspecialchars($rk['kode_antrean']) ?></span>
                                                    <div class="text-muted text-xs mt-1"><?= date('d M Y H:i', strtotime($rk['waktu_masuk'])) ?></div>
                                                </td>
                                                <td>
                                                    <span class="plate-badge small"><?= htmlspecialchars($rk['plat_nomor']) ?></span>
                                                    <div class="text-muted text-xs mt-1"><?= htmlspecialchars($rk['merek'] . ' ' . $rk['model']) ?></div>
                                                </td>
                                                <td>
                                                    <div class="small fw-semibold"><?= htmlspecialchars($rk['nama_layanan'] ?? '-') ?></div>
                                                </td>
                                                <td>
                                                    <span class="fw-bold small"><?= formatRupiah($rk['total_bayar']) ?></span>
                                                </td>
                                                <td>
                                                    <?= getStatusPembayaranBadge($rk['status_pembayaran']) ?>
                                                </td>
                                                <td>
                                                    <a href="nota.php?id=<?= $rk['id_transaksi'] ?>" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Lihat Nota">
                                                        <i class="bi bi-printer"></i>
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
            </div>
        </div>

    <!-- Modal Tambah Unit Kendaraan -->
    <div class="modal fade" id="modalTambahUnit" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="pelanggan_detail.php?id=<?= $idPelanggan ?>" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="tambah_kendaraan">

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-car-front-fill text-primary me-1"></i> Tambah Kendaraan untuk <?= htmlspecialchars($pelanggan['nama_pelanggan']) ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Plat Nomor *</label>
                            <input type="text" name="plat_nomor" class="form-control input-plat" placeholder="Contoh: B 9876 ABC" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Jenis Kendaraan *</label>
                            <select name="jenis_kendaraan" class="form-select" required>
                                <option value="Mobil">Mobil</option>
                                <option value="Motor">Motor</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Merek Kendaraan *</label>
                            <input type="text" name="merek" class="form-control" placeholder="Contoh: Honda, Toyota, Yamaha" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Model / Tipe Kendaraan</label>
                            <input type="text" name="model" class="form-control" placeholder="Contoh: Brio RS, Vario 160">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Warna Kendaraan</label>
                            <input type="text" name="warna" class="form-control" placeholder="Contoh: Hitam, Silver">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary-wf">Simpan Kendaraan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
