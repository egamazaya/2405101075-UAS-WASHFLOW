<?php
/**
 * WashFlow - Manajemen Antrean Kendaraan
 */
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Antrean Kendaraan';
$pdo = getDBConnection();
$currentUser = currentUser();

// Tangani Perubahan Status Pencucian via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrf();
    $idTransaksi = (int)($_POST['id_transaksi'] ?? 0);
    $action = $_POST['action'];

    if ($idTransaksi > 0) {
        if ($action === 'mulai_cuci') {
            $idPencuci = !empty($_POST['id_pencuci']) ? (int)$_POST['id_pencuci'] : null;

            // Perbarui status menjadi Sedang Dicuci & catat waktu mulai
            $stmt = $pdo->prepare("
                UPDATE transaksi 
                SET status_pencucian = 'Dicuci', waktu_mulai = NOW() 
                WHERE id_transaksi = ? AND status_pencucian = 'Menunggu'
            ");
            $stmt->execute([$idTransaksi]);

            if ($idPencuci) {
                // Update atau buat penugasan pencuci
                $stmtCheck = $pdo->prepare("SELECT id_penugasan FROM penugasan_pencuci WHERE id_transaksi = ?");
                $stmtCheck->execute([$idTransaksi]);
                if ($stmtCheck->fetch()) {
                    $stmtAss = $pdo->prepare("UPDATE penugasan_pencuci SET id_pencuci = ? WHERE id_transaksi = ?");
                    $stmtAss->execute([$idPencuci, $idTransaksi]);
                } else {
                    $stmtAss = $pdo->prepare("INSERT INTO penugasan_pencuci (id_transaksi, id_pencuci) VALUES (?, ?)");
                    $stmtAss->execute([$idTransaksi, $idPencuci]);
                }
            }

            logAktivitas($pdo, $currentUser['id_user'], 'Mulai Cuci', "Memulai pencucian kendaraan transaksi ID #{$idTransaksi}");
            setFlash('success', 'Status pengerjaan berhasil diubah: Sedang Dicuci.');

        } elseif ($action === 'selesai_cuci') {
            // Perbarui status menjadi Selesai & catat waktu selesai
            $stmt = $pdo->prepare("
                UPDATE transaksi 
                SET status_pencucian = 'Selesai', waktu_selesai = NOW() 
                WHERE id_transaksi = ? AND status_pencucian = 'Dicuci'
            ");
            $stmt->execute([$idTransaksi]);

            logAktivitas($pdo, $currentUser['id_user'], 'Selesai Cuci', "Menyelesaikan pencucian kendaraan transaksi ID #{$idTransaksi}");
            setFlash('success', 'Pencucian selesai! Kendaraan siap diserahkan ke pelanggan.');
        } elseif ($action === 'hapus_antrean') {
            // Pelanggan tidak jadi mencuci: hanya antrean yang masih menunggu & belum dibayar
            $stmt = $pdo->prepare("
                UPDATE transaksi 
                SET status_pembayaran = 'Dibatalkan', alasan_batal = 'Pelanggan tidak jadi mencuci' 
                WHERE id_transaksi = ? AND status_pencucian = 'Menunggu' AND status_pembayaran = 'Belum Lunas'
            ");
            $stmt->execute([$idTransaksi]);

            if ($stmt->rowCount() > 0) {
                $stmtPel = $pdo->prepare("
                    UPDATE pelanggan p JOIN transaksi t ON t.id_pelanggan = p.id_pelanggan
                    SET p.total_kunjungan = GREATEST(p.total_kunjungan - 1, 0)
                    WHERE t.id_transaksi = ?
                ");
                $stmtPel->execute([$idTransaksi]);
                logAktivitas($pdo, $currentUser['id_user'], 'Hapus Antrean', "Menghapus antrean transaksi ID #{$idTransaksi}");
                setFlash('success', 'Antrean berhasil dihapus.');
            } else {
                setFlash('danger', 'Antrean tidak bisa dihapus karena sudah diproses atau dibayar.');
            }
        } elseif ($action === 'ubah_pencuci') {
            $idPencuci = !empty($_POST['id_pencuci']) ? (int)$_POST['id_pencuci'] : null;
            if ($idPencuci) {
                $stmtCheck = $pdo->prepare("SELECT id_penugasan FROM penugasan_pencuci WHERE id_transaksi = ?");
                $stmtCheck->execute([$idTransaksi]);
                if ($stmtCheck->fetch()) {
                    $stmtAss = $pdo->prepare("UPDATE penugasan_pencuci SET id_pencuci = ? WHERE id_transaksi = ?");
                    $stmtAss->execute([$idPencuci, $idTransaksi]);
                } else {
                    $stmtAss = $pdo->prepare("INSERT INTO penugasan_pencuci (id_transaksi, id_pencuci) VALUES (?, ?)");
                    $stmtAss->execute([$idTransaksi, $idPencuci]);
                }
                setFlash('success', 'Petugas pencuci berhasil ditugaskan.');
            }
        }

        header('Location: ' . BASE_URL . 'pages/antrean.php');
        exit;
    }
}

// Filter Status & Tanggal
$filterStatus = $_GET['status'] ?? 'semua';
$filterTanggal = $_GET['tanggal'] ?? 'hari_ini';

$whereClauses = ["t.status_pembayaran != 'Dibatalkan'"];
$params = [];

if ($filterTanggal === 'hari_ini') {
    $whereClauses[] = "DATE(t.waktu_masuk) = CURDATE()";
} elseif ($filterTanggal === 'kemarin') {
    $whereClauses[] = "DATE(t.waktu_masuk) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
}

if ($filterStatus === 'Menunggu') {
    $whereClauses[] = "t.status_pencucian = 'Menunggu'";
} elseif ($filterStatus === 'Dicuci') {
    $whereClauses[] = "t.status_pencucian = 'Dicuci'";
} elseif ($filterStatus === 'Selesai') {
    $whereClauses[] = "t.status_pencucian = 'Selesai'";
} elseif ($filterStatus === 'Dibayar') {
    $whereClauses[] = "t.status_pembayaran = 'Dibayar'";
}

$whereSql = implode(' AND ', $whereClauses);

$query = "
    SELECT 
        t.id_transaksi,
        t.kode_antrean,
        t.kode_transaksi,
        t.waktu_masuk,
        t.waktu_mulai,
        t.waktu_selesai,
        t.status_pencucian,
        t.status_pembayaran,
        t.total_bayar,
        t.catatan,
        p.nama_pelanggan,
        p.no_telepon,
        k.plat_nomor,
        k.jenis_kendaraan,
        k.merek,
        k.model,
        dt.nama_layanan,
        dt.harga,
        u.id_user AS id_pencuci,
        u.nama_lengkap AS nama_pencuci
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    LEFT JOIN penugasan_pencuci pp ON t.id_transaksi = pp.id_transaksi
    LEFT JOIN users u ON pp.id_pencuci = u.id_user
    WHERE {$whereSql}
    ORDER BY 
        CASE 
            WHEN t.status_pencucian = 'Menunggu' THEN 1
            WHEN t.status_pencucian = 'Dicuci' THEN 2
            WHEN t.status_pencucian = 'Selesai' AND t.status_pembayaran = 'Belum Lunas' THEN 3
            ELSE 4
        END,
        t.id_transaksi DESC
";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$antreanList = $stmt->fetchAll();

// Ambil daftar petugas pencuci aktif untuk alokasi
$pencuciList = $pdo->query("SELECT id_user, nama_lengkap FROM users WHERE role = 'pencuci' AND status = 'aktif' ORDER BY nama_lengkap ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content">
        <!-- Header Page -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">Board Antrean Kendaraan</h3>
                <p class="text-muted small mb-0">Kelola dan pantau proses fisik pencucian serta status pembayaran kendaraan.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>pages/registrasi.php" class="btn btn-primary-wf">
                    <i class="bi bi-plus-circle-fill"></i> Input Kendaraan Baru
                </a>
                <button type="button" class="btn btn-light border" onclick="location.reload();" title="Segarkan Antrean">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </button>
            </div>
        </div>

        <?= renderFlashAlert() ?>

        <!-- Kotak Penjelasan Logika Alur Kerja (Sangat Jelas & Edukatif) -->
        <div class="alert alert-info border-info d-flex align-items-start gap-3 py-3 mb-4 rounded-3 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill fs-3 text-info mt-1"></i>
            <div class="small">
                <strong class="d-block text-dark fs-6 mb-1">💡 Memahami 2 Status Pada Antrean WashFlow:</strong>
                <div class="row g-2">
                    <div class="col-md-6">
                        <span class="badge bg-warning text-dark me-1">1. Status Pengerjaan Cuci</span> : 
                        <strong>Menunggu</strong> (antre di pit) &rarr; 
                        <strong>Dicuci</strong> (sedang dibersihkan) &rarr; 
                        <strong>Selesai</strong> (bersih & kering).
                    </div>
                    <div class="col-md-6">
                        <span class="badge bg-success me-1">2. Status Keuangan Kasir</span> : 
                        <strong>Belum Lunas</strong> (belum bayar) &rarr; 
                        <strong>Lunas</strong> (sudah bayar).
                    </div>
                </div>
                <div class="text-muted mt-2 pt-1 border-top border-info-subtle">
                    <em>Contoh: Jika kendaraan berstatus <strong>Menunggu + Lunas</strong>, artinya pelanggan sudah membayar lunas di awal (kasir di depan), namun kendaraannya secara fisik masih menunggu giliran masuk ke area cuci. Cukup klik tombol <strong>"Mulai Cuci"</strong> saat mobil mulai dikerjakan.</em>
                </div>
            </div>
        </div>

        <!-- Filter Tab & Search Bar -->
        <div class="card-wf mb-4">
            <div class="card-body p-3">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                    <!-- Status Filter Badges -->
                    <div class="d-flex flex-wrap gap-2">
                        <a href="?status=semua&tanggal=<?= $filterTanggal ?>" class="btn btn-sm <?= $filterStatus === 'semua' ? 'btn-primary' : 'btn-light border' ?>">Semua</a>
                        <a href="?status=Menunggu&tanggal=<?= $filterTanggal ?>" class="btn btn-sm <?= $filterStatus === 'Menunggu' ? 'btn-warning text-dark fw-bold' : 'btn-light border' ?>">
                            <i class="bi bi-clock-history me-1"></i> Menunggu Cuci
                        </a>
                        <a href="?status=Dicuci&tanggal=<?= $filterTanggal ?>" class="btn btn-sm <?= $filterStatus === 'Dicuci' ? 'btn-primary fw-bold' : 'btn-light border' ?>">
                            <i class="bi bi-water me-1"></i> Sedang Dicuci
                        </a>
                        <a href="?status=Selesai&tanggal=<?= $filterTanggal ?>" class="btn btn-sm <?= $filterStatus === 'Selesai' ? 'btn-success fw-bold' : 'btn-light border' ?>">
                            <i class="bi bi-check2-circle me-1"></i> Selesai Cuci
                        </a>
                        <a href="?status=Dibayar&tanggal=<?= $filterTanggal ?>" class="btn btn-sm <?= $filterStatus === 'Dibayar' ? 'btn-secondary fw-bold' : 'btn-light border' ?>">
                            <i class="bi bi-patch-check me-1"></i> Sudah Lunas
                        </a>
                    </div>

                    <!-- Filter Tanggal & Search Box -->
                    <div class="d-flex gap-2">
                        <select class="form-select form-select-sm" style="width: 140px;" onchange="location.href='?status=<?= $filterStatus ?>&tanggal=' + this.value">
                            <option value="hari_ini" <?= $filterTanggal === 'hari_ini' ? 'selected' : '' ?>>Hari Ini</option>
                            <option value="kemarin" <?= $filterTanggal === 'kemarin' ? 'selected' : '' ?>>Kemarin</option>
                            <option value="semua" <?= $filterTanggal === 'semua' ? 'selected' : '' ?>>Semua Tanggal</option>
                        </select>
                        <div class="input-group input-group-sm" style="min-width: 200px;">
                            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                            <input type="text" class="form-control" placeholder="Cari plat / antrean..." data-table-search="#tableAntrean">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Antrean Ramping, Lengkap & Aksi Langsung Terlihat -->
        <div class="card-wf">
            <div class="card-header bg-white">
                <h5 class="card-title">
                    <i class="bi bi-card-checklist text-primary"></i> Daftar Antrean Kendaraan (<?= count($antreanList) ?> unit)
                </h5>
                <span class="text-muted small">Update otomatis & real-time</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-wf mb-0 align-middle" id="tableAntrean">
                        <thead>
                            <tr class="table-light">
                                <th style="width: 130px;">Antrean</th>
                                <th>Kendaraan & Pelanggan</th>
                                <th>Paket Layanan</th>
                                <th>Petugas Pencuci</th>
                                <th style="width: 170px;">Status Progres</th>
                                <th class="text-center" style="width: 220px;">Aksi Cepat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($antreanList)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                        Tidak ada antrean kendaraan pada kategori filter ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($antreanList as $item): ?>
                                    <?php 
                                        $isMenunggu = ($item['status_pencucian'] === 'Menunggu');
                                        $isDicuci   = ($item['status_pencucian'] === 'Dicuci');
                                        $isSelesai  = ($item['status_pencucian'] === 'Selesai');
                                        $isLunas    = ($item['status_pembayaran'] === 'Dibayar');
                                    ?>
                                    <tr class="<?= $isDicuci ? 'table-primary bg-opacity-10' : ($isSelesai && $isLunas ? 'table-light' : '') ?>">
                                        <!-- Kolom 1: Kode Antrean & Waktu Masuk -->
                                        <td>
                                            <span class="badge bg-primary px-2 py-1 fs-6 d-inline-block"><?= htmlspecialchars($item['kode_antrean']) ?></span>
                                            <div class="small fw-semibold text-dark mt-1">
                                                <i class="bi bi-clock me-1 text-muted"></i><?= date('H:i', strtotime($item['waktu_masuk'])) ?> WIB
                                            </div>
                                            <div class="text-muted text-xs"><?= date('d/m/Y', strtotime($item['waktu_masuk'])) ?></div>
                                        </td>

                                        <!-- Kolom 2: Kendaraan & Pelanggan -->
                                        <td>
                                            <div class="d-flex align-items-center gap-2 mb-1">
                                                <span class="plate-badge small"><?= htmlspecialchars($item['plat_nomor']) ?></span>
                                                <span class="badge <?= $item['jenis_kendaraan'] === 'Mobil' ? 'bg-info text-dark' : 'bg-warning text-dark' ?>" style="font-size: 0.72rem;">
                                                    <?= htmlspecialchars($item['jenis_kendaraan']) ?>
                                                </span>
                                            </div>
                                            <div class="small text-dark fw-bold">
                                                <?= htmlspecialchars($item['merek'] . ' ' . $item['model']) ?>
                                            </div>
                                            <div class="small text-muted">
                                                <i class="bi bi-person me-1"></i><?= htmlspecialchars($item['nama_pelanggan']) ?> (<?= htmlspecialchars($item['no_telepon']) ?>)
                                            </div>
                                        </td>

                                        <!-- Kolom 3: Layanan & Tarif -->
                                        <td>
                                            <div class="small fw-bold text-dark"><?= htmlspecialchars($item['nama_layanan'] ?? '-') ?></div>
                                            <div class="fw-semibold text-primary small"><?= formatRupiah($item['harga'] ?? 0) ?></div>
                                            <?php if (!empty($item['catatan'])): ?>
                                                <div class="text-xs text-warning-emphasis bg-warning-subtle p-1 rounded mt-1" style="max-width: 200px;">
                                                    <i class="bi bi-chat-left-dots me-1"></i><?= htmlspecialchars($item['catatan']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Kolom 4: Petugas Pencuci -->
                                        <td>
                                            <?php if (!empty($item['nama_pencuci'])): ?>
                                                <div class="badge bg-light text-dark border px-2 py-1">
                                                    <i class="bi bi-person-fill text-primary me-1"></i><?= htmlspecialchars($item['nama_pencuci']) ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning">Belum Ditugaskan</span>
                                            <?php endif; ?>

                                            <?php if ($isMenunggu || $isDicuci): ?>
                                                <div class="mt-1">
                                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-xs" data-bs-toggle="modal" data-bs-target="#modalPencuci<?= $item['id_transaksi'] ?>">
                                                        <i class="bi bi-pencil-square me-1"></i>Atur Petugas
                                                    </button>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Kolom 5: Status Ganda (Fisik Cuci + Kasir) -->
                                        <td>
                                            <!-- Status Pengerjaan Fisik -->
                                            <div class="mb-1">
                                                <?php if ($isMenunggu): ?>
                                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Menunggu Cuci</span>
                                                <?php elseif ($isDicuci): ?>
                                                    <span class="badge bg-primary"><i class="bi bi-water me-1"></i>Sedang Dicuci</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i>Selesai Cuci</span>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Status Pembayaran Kasir -->
                                            <div>
                                                <?php if ($isLunas): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success">
                                                        <i class="bi bi-patch-check-fill me-1"></i>Kasir: Lunas
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger-subtle text-danger border border-danger">
                                                        <i class="bi bi-cash me-1"></i>Kasir: Belum Bayar
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>

                                        <!-- Kolom 6: Aksi Cepat (Terlihat Jelas Tanpa Terpotong) -->
                                        <td class="text-center">
                                            <div class="d-flex flex-wrap justify-content-center gap-1">
                                                <!-- Aksi Cuci: Mulai Cuci Langsung (1-Klik) -->
                                                <?php if ($isMenunggu): ?>
                                                    <form action="antrean.php" method="POST" class="d-inline">
                                                        <?= csrfField() ?>
                                                        <input type="hidden" name="action" value="mulai_cuci">
                                                        <input type="hidden" name="id_transaksi" value="<?= $item['id_transaksi'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-primary py-1 px-2 fw-semibold" title="Mulai Proses Cuci Kendaraan">
                                                            <i class="bi bi-play-circle-fill me-1"></i>Mulai Cuci
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <!-- Hapus antrean jika pelanggan tidak jadi mencuci -->
                                                <?php if ($isMenunggu && !$isLunas): ?>
                                                    <form action="antrean.php" method="POST" class="d-inline">
                                                        <?= csrfField() ?>
                                                        <input type="hidden" name="action" value="hapus_antrean">
                                                        <input type="hidden" name="id_transaksi" value="<?= $item['id_transaksi'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" data-confirm="Hapus antrean kendaraan <?= htmlspecialchars($item['plat_nomor']) ?>?" title="Pelanggan tidak jadi mencuci">
                                                            <i class="bi bi-trash me-1"></i>Hapus
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <!-- Aksi Cuci: Selesaikan Cuci (1-Klik) -->
                                                <?php if ($isDicuci): ?>
                                                    <form action="antrean.php" method="POST" class="d-inline">
                                                        <?= csrfField() ?>
                                                        <input type="hidden" name="action" value="selesai_cuci">
                                                        <input type="hidden" name="id_transaksi" value="<?= $item['id_transaksi'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-success py-1 px-2 fw-semibold" data-confirm="Tandai pencucian kendaraan <?= htmlspecialchars($item['plat_nomor']) ?> telah selesai?" title="Tandai Selesai Cuci">
                                                            <i class="bi bi-check2-circle me-1"></i>Selesai Cuci
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <!-- Aksi Kasir: Bayar (Jika Belum Lunas) -->
                                                <?php if (!$isLunas): ?>
                                                    <a href="<?= BASE_URL ?>pages/pembayaran.php?id=<?= $item['id_transaksi'] ?>" class="btn btn-sm btn-accent-wf py-1 px-2" title="Proses Pembayaran Kasir">
                                                        <i class="bi bi-cash-coin me-1"></i>Bayar
                                                    </a>
                                                <?php endif; ?>

                                                <!-- Status Jika Sudah Selesai Cuci & Sudah Lunas -->
                                                <?php if ($isSelesai && $isLunas): ?>
                                                    <span class="badge bg-success py-2 px-2">
                                                        <i class="bi bi-check-all me-1"></i>Siap Diambil
                                                    </span>
                                                <?php endif; ?>

                                                <!-- Tombol Cetak Nota Thermal -->
                                                <a href="<?= BASE_URL ?>pages/nota.php?id=<?= $item['id_transaksi'] ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Cetak Nota / Struk Thermal">
                                                    <i class="bi bi-printer"></i>
                                                </a>

                                                <!-- Tombol Link Cek Status Publik -->
                                                <a href="<?= BASE_URL ?>cek-status.php?kode=<?= urlencode($item['kode_antrean']) ?>" target="_blank" class="btn btn-sm btn-outline-info py-1 px-2" title="Lihat Status Publik">
                                                    <i class="bi bi-box-arrow-up-right"></i>
                                                </a>
                                            </div>

                                            <!-- Modal Ganti / Pilih Petugas Pencuci -->
                                            <div class="modal fade text-start" id="modalPencuci<?= $item['id_transaksi'] ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered modal-sm">
                                                    <div class="modal-content">
                                                        <form action="antrean.php" method="POST">
                                                            <?= csrfField() ?>
                                                            <input type="hidden" name="action" value="ubah_pencuci">
                                                            <input type="hidden" name="id_transaksi" value="<?= $item['id_transaksi'] ?>">

                                                            <div class="modal-header py-2">
                                                                <h6 class="modal-title fw-bold">Tugaskan Pencuci</h6>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body py-3">
                                                                <label class="form-label small fw-semibold">Pilih Petugas:</label>
                                                                <select name="id_pencuci" class="form-select form-select-sm" required>
                                                                    <option value="">-- Pilih Pencuci --</option>
                                                                    <?php foreach ($pencuciList as $wash): ?>
                                                                        <option value="<?= $wash['id_user'] ?>" <?= ($item['id_pencuci'] == $wash['id_user']) ? 'selected' : '' ?>>
                                                                            <?= htmlspecialchars($wash['nama_lengkap']) ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
                                                            <div class="modal-footer py-2">
                                                                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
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
