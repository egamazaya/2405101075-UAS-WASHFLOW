<?php
/**
 * WashFlow - Dashboard & Tugas Kerja Pencuci (Washer Portal)
 */
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Tugas Cuci Saya';
$pdo = getDBConnection();
$currentUser = currentUser();
$idPencuci = $currentUser['id_user'];

// Tangani Aksi Cepat Pencuci (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrf();
    $action = $_POST['action'];
    $idTransaksi = (int)($_POST['id_transaksi'] ?? 0);

    if ($idTransaksi > 0) {
        if ($action === 'mulai_cuci') {
            // Pastikan penugasan ke pencuci ini
            $stmtCek = $pdo->prepare("SELECT id_penugasan FROM penugasan_pencuci WHERE id_transaksi = ?");
            $stmtCek->execute([$idTransaksi]);
            if ($stmtCek->fetch()) {
                $stmtAss = $pdo->prepare("UPDATE penugasan_pencuci SET id_pencuci = ? WHERE id_transaksi = ?");
                $stmtAss->execute([$idPencuci, $idTransaksi]);
            } else {
                $stmtAss = $pdo->prepare("INSERT INTO penugasan_pencuci (id_transaksi, id_pencuci) VALUES (?, ?)");
                $stmtAss->execute([$idTransaksi, $idPencuci]);
            }

            // Ubah status dan rekam waktu mulai
            $stmt = $pdo->prepare("UPDATE transaksi SET status_pencucian = 'Dicuci', waktu_mulai = NOW() WHERE id_transaksi = ?");
            $stmt->execute([$idTransaksi]);

            logAktivitas($pdo, $idPencuci, 'Mulai Cuci', "Pencuci {$currentUser['nama_lengkap']} memulai cuci transaksi #{$idTransaksi}");
            setFlash('success', 'Pekerjaan pencucian berhasil dimulai! Waktu mulai tercatat.');

        } elseif ($action === 'selesai_cuci') {
            // Ubah status dan rekam waktu selesai
            $stmt = $pdo->prepare("UPDATE transaksi SET status_pencucian = 'Selesai', waktu_selesai = NOW() WHERE id_transaksi = ?");
            $stmt->execute([$idTransaksi]);

            logAktivitas($pdo, $idPencuci, 'Selesai Cuci', "Pencuci {$currentUser['nama_lengkap']} menyelesaikan cuci transaksi #{$idTransaksi}");
            setFlash('success', 'Pekerjaan selesai! Kendaraan siap diambil & dibayar di kasir.');
        }

        header('Location: pencuci_tugas.php');
        exit;
    }
}

// 1. Tugas Saya yang Sedang Aktif (Sedang Dicuci & Menunggu)
$stmtSaya = $pdo->prepare("
    SELECT 
        t.*,
        p.nama_pelanggan,
        k.plat_nomor,
        k.jenis_kendaraan,
        k.merek,
        k.model,
        k.warna,
        dt.nama_layanan,
        dt.harga,
        l.estimasi_durasi
    FROM penugasan_pencuci pp
    JOIN transaksi t ON pp.id_transaksi = t.id_transaksi
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    LEFT JOIN layanan l ON dt.id_layanan = l.id_layanan
    WHERE pp.id_pencuci = ? 
      AND t.status_pencucian IN ('Menunggu', 'Dicuci')
      AND t.status_pembayaran != 'Dibatalkan'
    ORDER BY 
        CASE t.status_pencucian WHEN 'Dicuci' THEN 1 ELSE 2 END,
        t.waktu_masuk ASC
");
$stmtSaya->execute([$idPencuci]);
$tugasSaya = $stmtSaya->fetchAll();

// 2. Tugas yang Sudah Selesai Dikerjakan Hari Ini oleh Saya
$stmtSelesai = $pdo->prepare("
    SELECT 
        t.*,
        p.nama_pelanggan,
        k.plat_nomor,
        k.merek,
        k.model,
        dt.nama_layanan
    FROM penugasan_pencuci pp
    JOIN transaksi t ON pp.id_transaksi = t.id_transaksi
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    WHERE pp.id_pencuci = ? 
      AND t.status_pencucian = 'Selesai'
      AND DATE(t.waktu_selesai) = CURDATE()
    ORDER BY t.waktu_selesai DESC
");
$stmtSelesai->execute([$idPencuci]);
$riwayatSelesai = $stmtSelesai->fetchAll();

// 3. Antrean Menunggu Tanpa Petugas (Bisa Diambil)
$stmtBebas = $pdo->query("
    SELECT 
        t.*,
        p.nama_pelanggan,
        k.plat_nomor,
        k.jenis_kendaraan,
        k.merek,
        k.model,
        dt.nama_layanan,
        l.estimasi_durasi
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    LEFT JOIN layanan l ON dt.id_layanan = l.id_layanan
    LEFT JOIN penugasan_pencuci pp ON t.id_transaksi = pp.id_transaksi
    WHERE t.status_pencucian = 'Menunggu'
      AND (pp.id_pencuci IS NULL OR pp.id_pencuci = 0)
      AND t.status_pembayaran != 'Dibatalkan'
    ORDER BY t.waktu_masuk ASC
");
$antreanBebas = $stmtBebas->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content">
        <!-- Header Sambutan Pencuci -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="bi bi-person-workspace text-primary me-2"></i>Tugas Cuci Saya
                </h3>
                <p class="text-muted small mb-0">Halo <strong><?= htmlspecialchars($currentUser['nama_lengkap']) ?></strong>, perbarui status pekerjaan saat mulai dan selesai mencuci.</p>
            </div>
            <div>
                <button type="button" class="btn btn-light border" onclick="location.reload()">
                    <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                </button>
            </div>
        </div>

        <?= renderFlashAlert() ?>

        <!-- Stat Counter Singkat -->
        <div class="row g-3 mb-4">
            <div class="col-sm-4">
                <div class="stat-card stat-amber">
                    <div class="stat-info">
                        <p>Tugas Aktif Saat Ini</p>
                        <h3><?= count($tugasSaya) ?> <span class="fs-6 fw-normal text-muted">unit</span></h3>
                    </div>
                    <div class="stat-icon icon-amber"><i class="bi bi-water"></i></div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="stat-card stat-green">
                    <div class="stat-info">
                        <p>Selesai Hari Ini</p>
                        <h3><?= count($riwayatSelesai) ?> <span class="fs-6 fw-normal text-muted">unit</span></h3>
                    </div>
                    <div class="stat-icon icon-green"><i class="bi bi-check2-circle"></i></div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="stat-card stat-blue">
                    <div class="stat-info">
                        <p>Antrean Bebas Menunggu</p>
                        <h3><?= count($antreanBebas) ?> <span class="fs-6 fw-normal text-muted">unit</span></h3>
                    </div>
                    <div class="stat-icon icon-blue"><i class="bi bi-inbox"></i></div>
                </div>
            </div>
        </div>

        <!-- Tugas Aktif Saya -->
        <h5 class="fw-bold text-dark mb-3">
            <i class="bi bi-fire text-danger me-1"></i> Pekerjaan Aktif Saya (<?= count($tugasSaya) ?> Unit)
        </h5>

        <?php if (empty($tugasSaya)): ?>
            <div class="card-wf p-4 text-center mb-4">
                <i class="bi bi-check-circle text-success fs-1 d-block mb-2"></i>
                <h5 class="fw-bold">Tidak ada kendaraan yang sedang ditugaskan!</h5>
                <p class="text-muted small mb-0">Silakan ambil kendaraan dari daftar antrean umum di bawah jika tersedia.</p>
            </div>
        <?php else: ?>
            <div class="row g-3 mb-4">
                <?php foreach ($tugasSaya as $t): ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="queue-card <?= $t['status_pencucian'] === 'Dicuci' ? 'status-dicuci bg-primary-subtle border-primary' : 'status-menunggu' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary fs-6"><?= htmlspecialchars($t['kode_antrean']) ?></span>
                                <?= getStatusPencucianBadge($t['status_pencucian']) ?>
                            </div>

                            <div class="my-2">
                                <span class="plate-badge fs-5"><?= htmlspecialchars($t['plat_nomor']) ?></span>
                            </div>

                            <div class="fw-bold text-dark fs-6 mt-1">
                                <?= htmlspecialchars($t['merek'] . ' ' . $t['model']) ?> 
                                <span class="badge <?= $t['jenis_kendaraan'] === 'Mobil' ? 'bg-info text-dark' : 'bg-warning text-dark' ?> small"><?= $t['jenis_kendaraan'] ?></span>
                            </div>

                            <div class="text-muted small mb-2">
                                <strong>Paket:</strong> <?= htmlspecialchars($t['nama_layanan']) ?> (± <?= $t['estimasi_durasi'] ?? 30 ?> mnt)
                            </div>

                            <?php if (!empty($t['catatan'])): ?>
                                <div class="p-2 rounded bg-warning-subtle text-warning-emphasis small mb-3 border border-warning">
                                    <i class="bi bi-chat-left-dots-fill me-1"></i> <strong>Catatan:</strong> <?= htmlspecialchars($t['catatan']) ?>
                                </div>
                            <?php endif; ?>

                            <!-- Waktu Mulai & Estimasi -->
                            <?php if ($t['status_pencucian'] === 'Dicuci' && !empty($t['waktu_mulai'])): ?>
                                <div class="small text-muted mb-3">
                                    <i class="bi bi-stopwatch me-1"></i> Mulai cuci: <strong><?= date('H:i', strtotime($t['waktu_mulai'])) ?> WIB</strong>
                                </div>
                            <?php endif; ?>

                            <!-- Tombol Aksi Cepat -->
                            <div class="pt-2 border-top">
                                <?php if ($t['status_pencucian'] === 'Menunggu'): ?>
                                    <form action="pencuci_tugas.php" method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="mulai_cuci">
                                        <input type="hidden" name="id_transaksi" value="<?= $t['id_transaksi'] ?>">
                                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
                                            <i class="bi bi-play-circle-fill me-1"></i> Mulai Cuci Sekarang
                                        </button>
                                    </form>
                                <?php elseif ($t['status_pencucian'] === 'Dicuci'): ?>
                                    <form action="pencuci_tugas.php" method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="selesai_cuci">
                                        <input type="hidden" name="id_transaksi" value="<?= $t['id_transaksi'] ?>">
                                        <button type="submit" class="btn btn-success w-100 py-2 fw-bold" data-confirm="Apakah Anda sudah memastikan kendaraan <?= htmlspecialchars($t['plat_nomor']) ?> selesai dicuci dan kering?">
                                            <i class="bi bi-check2-circle me-1"></i> Selesaikan Pekerjaan
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Antrean Bebas (Bisa Diambil) -->
        <?php if (!empty($antreanBebas)): ?>
            <h5 class="fw-bold text-dark mb-3 mt-4">
                <i class="bi bi-inbox text-primary me-1"></i> Antrean Menunggu Belum Ditugaskan (<?= count($antreanBebas) ?> Unit)
            </h5>
            <div class="row g-3 mb-4">
                <?php foreach ($antreanBebas as $b): ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="queue-card status-menunggu">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary"><?= htmlspecialchars($b['kode_antrean']) ?></span>
                                <span class="badge bg-warning text-dark">Menunggu Petugas</span>
                            </div>
                            <span class="plate-badge mb-2"><?= htmlspecialchars($b['plat_nomor']) ?></span>
                            <div class="fw-bold text-dark small mt-1"><?= htmlspecialchars($b['merek'] . ' ' . $b['model']) ?> (<?= $b['jenis_kendaraan'] ?>)</div>
                            <div class="text-muted small mb-3">Paket: <?= htmlspecialchars($b['nama_layanan']) ?></div>

                            <form action="pencuci_tugas.php" method="POST">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="mulai_cuci">
                                <input type="hidden" name="id_transaksi" value="<?= $b['id_transaksi'] ?>">
                                <button type="submit" class="btn btn-outline-primary w-100 py-2 fw-bold">
                                    <i class="bi bi-hand-index-thumb me-1"></i> Ambil & Mulai Cuci Ini
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Riwayat Selesai Hari Ini -->
        <h5 class="fw-bold text-dark mb-3 mt-4">
            <i class="bi bi-check2-all text-success me-1"></i> Kendaraan yang Anda Selesaikan Hari Ini (<?= count($riwayatSelesai) ?> Unit)
        </h5>
        <div class="card-wf">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-wf mb-0">
                        <thead>
                            <tr>
                                <th>Antrean</th>
                                <th>Plat Nomor</th>
                                <th>Kendaraan</th>
                                <th>Layanan</th>
                                <th>Mulai Cuci</th>
                                <th>Selesai Cuci</th>
                                <th>Durasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($riwayatSelesai)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Belum ada unit yang diselesaikan hari ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($riwayatSelesai as $rs): ?>
                                    <tr>
                                        <td><span class="badge bg-primary"><?= htmlspecialchars($rs['kode_antrean']) ?></span></td>
                                        <td><span class="plate-badge small"><?= htmlspecialchars($rs['plat_nomor']) ?></span></td>
                                        <td class="small"><?= htmlspecialchars($rs['merek'] . ' ' . $rs['model']) ?></td>
                                        <td class="small fw-semibold"><?= htmlspecialchars($rs['nama_layanan'] ?? '-') ?></td>
                                        <td class="small text-muted"><?= !empty($rs['waktu_mulai']) ? date('H:i', strtotime($rs['waktu_mulai'])) . ' WIB' : '-' ?></td>
                                        <td class="small text-success fw-bold"><?= !empty($rs['waktu_selesai']) ? date('H:i', strtotime($rs['waktu_selesai'])) . ' WIB' : '-' ?></td>
                                        <td class="small text-muted"><?= hitungDurasi($rs['waktu_mulai'], $rs['waktu_selesai']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
