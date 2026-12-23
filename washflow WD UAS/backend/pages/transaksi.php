<?php
/**
 * WashFlow - Riwayat Transaksi & Pembatalan (Audit Log)
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole(['admin', 'kasir'], BASE_URL . 'login.php');

$pageTitle = 'Riwayat Transaksi';
$pdo = getDBConnection();
$currentUser = currentUser();

// Tangani Pembatalan Transaksi oleh Admin (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'batalkan_transaksi') {
    validateCsrf();
    requireRole(['admin'], BASE_URL . 'pages/transaksi.php');

    $idTransaksi = (int)($_POST['id_transaksi'] ?? 0);
    $alasanBatal = trim($_POST['alasan_batal'] ?? '');

    if ($idTransaksi > 0 && !empty($alasanBatal)) {
        try {
            $pdo->beginTransaction();

            $stmtTrx = $pdo->prepare("SELECT * FROM transaksi WHERE id_transaksi = ? FOR UPDATE");
            $stmtTrx->execute([$idTransaksi]);
            $trx = $stmtTrx->fetch();

            if (!$trx) {
                throw new Exception("Transaksi tidak ditemukan.");
            }

            if ($trx['status_pembayaran'] === 'Dibatalkan') {
                throw new Exception("Transaksi ini sudah dalam status dibatalkan sebelumnya.");
            }

            // Kembalikan Poin yang Digunakan (Refund Poin ke Pelanggan)
            if ($trx['poin_digunakan'] > 0) {
                $stmtRef = $pdo->prepare("UPDATE pelanggan SET poin_member = poin_member + ? WHERE id_pelanggan = ?");
                $stmtRef->execute([$trx['poin_digunakan'], $trx['id_pelanggan']]);

                $stmtHistRef = $pdo->prepare("
                    INSERT INTO riwayat_poin (id_pelanggan, id_transaksi, jenis, jumlah_poin, saldo_sebelum, saldo_sesudah, keterangan)
                    VALUES (?, ?, 'masuk', ?, 0, 0, ?)
                ");
                $stmtHistRef->execute([
                    $trx['id_pelanggan'],
                    $idTransaksi,
                    $trx['poin_digunakan'],
                    "Pengembalian {$trx['poin_digunakan']} poin atas pembatalan transaksi {$trx['kode_transaksi']}"
                ]);
            }

            // Tarik kembali Poin yang Sempat Didapat jika transaksi sudah pernah lunas
            if ($trx['poin_didapat'] > 0) {
                $stmtRev = $pdo->prepare("UPDATE pelanggan SET poin_member = GREATEST(0, poin_member - ?) WHERE id_pelanggan = ?");
                $stmtRev->execute([$trx['poin_didapat'], $trx['id_pelanggan']]);

                $stmtHistRev = $pdo->prepare("
                    INSERT INTO riwayat_poin (id_pelanggan, id_transaksi, jenis, jumlah_poin, saldo_sebelum, saldo_sesudah, keterangan)
                    VALUES (?, ?, 'keluar', ?, 0, 0, ?)
                ");
                $stmtHistRev->execute([
                    $trx['id_pelanggan'],
                    $idTransaksi,
                    $trx['poin_didapat'],
                    "Pembatalan reward {$trx['poin_didapat']} poin atas pembatalan transaksi {$trx['kode_transaksi']}"
                ]);
            }

            // Update status transaksi menjadi Dibatalkan
            $stmtUpdate = $pdo->prepare("UPDATE transaksi SET status_pembayaran = 'Dibatalkan', alasan_batal = ? WHERE id_transaksi = ?");
            $stmtUpdate->execute([$alasanBatal, $idTransaksi]);

            // Catat ke Log Aktivitas
            logAktivitas($pdo, $currentUser['id_user'], 'Pembatalan Transaksi', "Membatalkan transaksi {$trx['kode_transaksi']} (#{$idTransaksi}). Alasan: {$alasanBatal}");

            $pdo->commit();
            setFlash('success', "Transaksi {$trx['kode_transaksi']} berhasil dibatalkan.");

        } catch (Exception $e) {
            $pdo->rollBack();
            setFlash('danger', 'Gagal membatalkan transaksi: ' . $e->getMessage());
        }
    }
    header('Location: transaksi.php');
    exit;
}

// Filter Pencarian
$statusFilter = $_GET['status'] ?? 'semua';
$tglMulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tglSelesai = $_GET['tgl_selesai'] ?? date('Y-m-d');
$keyword = trim($_GET['q'] ?? '');

$whereClauses = ["DATE(t.waktu_masuk) BETWEEN ? AND ?"];
$params = [$tglMulai, $tglSelesai];

if ($statusFilter !== 'semua') {
    if (in_array($statusFilter, ['Menunggu', 'Dicuci', 'Selesai'])) {
        $whereClauses[] = "t.status_pencucian = ?";
        $params[] = $statusFilter;
    } elseif (in_array($statusFilter, ['Belum Lunas', 'Dibayar', 'Dibatalkan'])) {
        $whereClauses[] = "t.status_pembayaran = ?";
        $params[] = $statusFilter;
    }
}

if (!empty($keyword)) {
    $whereClauses[] = "(t.kode_transaksi LIKE ? OR t.kode_antrean LIKE ? OR k.plat_nomor LIKE ? OR p.nama_pelanggan LIKE ?)";
    $kw = "%{$keyword}%";
    $params[] = $kw;
    $params[] = $kw;
    $params[] = $kw;
    $params[] = $kw;
}

$whereSql = implode(' AND ', $whereClauses);

$query = "
    SELECT 
        t.*,
        p.nama_pelanggan,
        p.no_telepon,
        k.plat_nomor,
        k.jenis_kendaraan,
        k.merek,
        k.model,
        dt.nama_layanan,
        pm.nomor_invoice,
        pm.metode_pembayaran,
        pm.waktu_bayar,
        u_kasir.nama_lengkap AS nama_kasir
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    LEFT JOIN pembayaran pm ON t.id_transaksi = pm.id_transaksi
    LEFT JOIN users u_kasir ON t.id_kasir = u_kasir.id_user
    WHERE {$whereSql}
    ORDER BY t.id_transaksi DESC
";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transaksiList = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">Riwayat Transaksi</h3>
                <p class="text-muted small mb-0">Arsip seluruh transaksi kendaraan, rincian pembayaran, dan status nota.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="laporan.php" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-graph-up-arrow me-1"></i> Buka Laporan Pendapatan
                </a>
            </div>
        </div>

        <?= renderFlashAlert() ?>

        <!-- Form Filter & Pencarian -->
        <div class="card-wf mb-4">
            <div class="card-body p-3">
                <form action="transaksi.php" method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-muted">Dari Tanggal</label>
                        <input type="date" name="tgl_mulai" class="form-control form-control-sm" value="<?= htmlspecialchars($tglMulai) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-muted">Sampai Tanggal</label>
                        <input type="date" name="tgl_selesai" class="form-control form-control-sm" value="<?= htmlspecialchars($tglSelesai) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold text-muted">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                            <option value="Dibayar" <?= $statusFilter === 'Dibayar' ? 'selected' : '' ?>>Lunas (Dibayar)</option>
                            <option value="Belum Lunas" <?= $statusFilter === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                            <option value="Dibatalkan" <?= $statusFilter === 'Dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-muted">Cari Plat / Kode / Nama</label>
                        <input type="text" name="q" class="form-control form-control-sm" placeholder="Contoh: B 1234 atau TRX..." value="<?= htmlspecialchars($keyword) ?>">
                    </div>
                    <div class="col-md-1 d-grid">
                        <button type="submit" class="btn btn-sm btn-accent-wf">Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabel Riwayat Transaksi -->
        <div class="card-wf">
            <div class="card-header">
                <h5 class="card-title">
                    <i class="bi bi-clock-history text-primary"></i> Data Transaksi (<?= count($transaksiList) ?> data)
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-wf mb-0">
                        <thead>
                            <tr>
                                <th>Kode Transaksi</th>
                                <th>Tanggal & Waktu</th>
                                <th>Pelanggan</th>
                                <th>Plat Nomor</th>
                                <th>Paket Layanan</th>
                                <th>Total Pembayaran</th>
                                <th>Metode Bayar</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transaksiList)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-5">
                                        <i class="bi bi-search fs-1 text-secondary opacity-50 d-block mb-2"></i>
                                        Tidak ditemukan transaksi pada rentang periode dan filter ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($transaksiList as $t): ?>
                                    <tr class="<?= $t['status_pembayaran'] === 'Dibatalkan' ? 'bg-light text-muted opacity-75' : '' ?>">
                                        <td>
                                            <a href="nota.php?id=<?= $t['id_transaksi'] ?>" class="fw-bold text-dark text-decoration-none">
                                                <?= htmlspecialchars($t['kode_transaksi']) ?>
                                            </a>
                                            <div class="text-xs text-muted">Antrean: <?= htmlspecialchars($t['kode_antrean']) ?></div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= date('d/m/Y', strtotime($t['waktu_masuk'])) ?></div>
                                            <div class="text-xs text-muted"><?= date('H:i', strtotime($t['waktu_masuk'])) ?> WIB</div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark small"><?= htmlspecialchars($t['nama_pelanggan']) ?></div>
                                            <div class="text-xs text-muted"><?= htmlspecialchars($t['no_telepon']) ?></div>
                                        </td>
                                        <td>
                                            <span class="plate-badge small"><?= htmlspecialchars($t['plat_nomor']) ?></span>
                                            <div class="text-xs text-muted mt-1"><?= htmlspecialchars($t['merek'] . ' ' . $t['model']) ?></div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= htmlspecialchars($t['nama_layanan'] ?? '-') ?></div>
                                        </td>
                                        <td>
                                            <span class="fw-bold fs-6 <?= $t['status_pembayaran'] === 'Dibatalkan' ? 'text-decoration-line-through text-muted' : 'text-primary' ?>">
                                                <?= formatRupiah($t['total_bayar']) ?>
                                            </span>
                                            <?php if ($t['diskon'] > 0 || $t['diskon_poin'] > 0): ?>
                                                <div class="text-xs text-danger">Hemat: <?= formatRupiah($t['diskon'] + $t['diskon_poin']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($t['metode_pembayaran'])): ?>
                                                <span class="badge bg-light text-dark border">
                                                    <?= htmlspecialchars($t['metode_pembayaran']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= getStatusPembayaranBadge($t['status_pembayaran']) ?>
                                            <?php if ($t['status_pembayaran'] === 'Dibatalkan' && !empty($t['alasan_batal'])): ?>
                                                <div class="text-xs text-danger mt-1" title="<?= htmlspecialchars($t['alasan_batal']) ?>">
                                                    Alasan: <?= htmlspecialchars(substr($t['alasan_batal'], 0, 25)) ?>...
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-1">
                                                <a href="nota.php?id=<?= $t['id_transaksi'] ?>" class="btn btn-sm btn-outline-secondary" title="Cetak / Buka Nota">
                                                    <i class="bi bi-printer"></i>
                                                </a>

                                                <!-- Tombol Batalkan Transaksi (Khusus Admin) -->
                                                <?php if (hasRole('admin') && $t['status_pembayaran'] !== 'Dibatalkan'): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalBatal<?= $t['id_transaksi'] ?>" title="Batalkan Transaksi">
                                                        <i class="bi bi-x-circle"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Modal Pembatalan Transaksi -->
                                            <?php if (hasRole('admin') && $t['status_pembayaran'] !== 'Dibatalkan'): ?>
                                                <div class="modal fade text-start" id="modalBatal<?= $t['id_transaksi'] ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content">
                                                            <form action="transaksi.php" method="POST">
                                                                <?= csrfField() ?>
                                                                <input type="hidden" name="action" value="batalkan_transaksi">
                                                                <input type="hidden" name="id_transaksi" value="<?= $t['id_transaksi'] ?>">

                                                                <div class="modal-header bg-danger text-white">
                                                                    <h5 class="modal-title fw-bold">
                                                                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Batalkan Transaksi
                                                                    </h5>
                                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <div class="alert alert-warning small">
                                                                        <strong>Perhatian:</strong> Membatalkan transaksi akan membatalkan status bayar, mengembalikan poin yang ditukarkan, menarik reward poin, dan mengecualikan transaksi ini dari seluruh laporan pendapatan.
                                                                    </div>
                                                                    <p class="small mb-2">
                                                                        Kode Transaksi: <strong><?= htmlspecialchars($t['kode_transaksi']) ?></strong><br>
                                                                        Plat: <strong><?= htmlspecialchars($t['plat_nomor']) ?></strong> (<?= htmlspecialchars($t['nama_pelanggan']) ?>)<br>
                                                                        Nominal: <strong><?= formatRupiah($t['total_bayar']) ?></strong>
                                                                    </p>
                                                                    <div class="mb-3">
                                                                        <label class="form-label small fw-semibold">Alasan Pembatalan Transaksi *</label>
                                                                        <textarea name="alasan_batal" class="form-control" rows="3" placeholder="Contoh: Kesalahan input jenis layanan oleh kasir, pelanggan komplain..." required></textarea>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                                                                    <button type="submit" class="btn btn-danger">Batalkan Sekarang</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>