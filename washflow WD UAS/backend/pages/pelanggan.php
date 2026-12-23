<?php
/**
 * WashFlow - Manajemen Data Pelanggan & Kendaraan
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole(['admin', 'kasir'], BASE_URL . 'login.php');

$pageTitle = 'Data Pelanggan & Kendaraan';
$pdo = getDBConnection();
$currentUser = currentUser();

// Tangani Edit Pelanggan (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrf();
    $action = $_POST['action'];

    if ($action === 'edit_pelanggan') {
        $idPel = (int)($_POST['id_pelanggan'] ?? 0);
        $nama = trim($_POST['nama_pelanggan'] ?? '');
        $telepon = cleanPhone($_POST['no_telepon'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if ($idPel > 0 && !empty($nama) && !empty($telepon)) {
            $stmtCek = $pdo->prepare("SELECT id_pelanggan FROM pelanggan WHERE no_telepon = ? AND id_pelanggan != ?");
            $stmtCek->execute([$telepon, $idPel]);
            if ($stmtCek->fetch()) {
                setFlash('danger', 'Nomor telepon tersebut sudah digunakan oleh pelanggan lain.');
            } else {
                $stmt = $pdo->prepare("UPDATE pelanggan SET nama_pelanggan = ?, no_telepon = ?, alamat = ? WHERE id_pelanggan = ?");
                $stmt->execute([$nama, $telepon, $alamat, $idPel]);
                logAktivitas($pdo, $currentUser['id_user'], 'Edit Pelanggan', "Mengubah data pelanggan ID #{$idPel}");
                setFlash('success', "Data pelanggan {$nama} berhasil diperbarui!");
            }
        }
    }

    header('Location: ' . BASE_URL . 'pages/pelanggan.php');
    exit;
}

// Query Pelanggan beserta Ringkasan Kendaraan
$search = trim($_GET['q'] ?? '');
$params = [];
$whereClause = "";

if (!empty($search)) {
    $whereClause = "WHERE p.nama_pelanggan LIKE ? OR p.no_telepon LIKE ? OR k.plat_nomor LIKE ?";
    $term = "%{$search}%";
    $params = [$term, $term, $term];
}

$query = "
    SELECT 
        p.*,
        COUNT(DISTINCT k.id_kendaraan) AS total_kendaraan,
        GROUP_CONCAT(DISTINCT CONCAT(k.plat_nomor, ' (', k.merek, ')') SEPARATOR ', ') AS daftar_kendaraan
    FROM pelanggan p
    LEFT JOIN kendaraan k ON p.id_pelanggan = k.id_pelanggan
    {$whereClause}
    GROUP BY p.id_pelanggan
    ORDER BY p.id_pelanggan DESC
";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$pelangganList = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper" class="min-w-0 overflow-hidden">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content" class="w-100 min-w-0">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">Data Pelanggan & Kendaraan</h3>
                <p class="text-muted small mb-0">Kelola informasi kontak pelanggan, kendaraan terdaftar, dan saldo poin loyalitas.</p>
            </div>
        </div>

        <?= renderFlashAlert() ?>

        <!-- Search & Info Bar -->
        <div class="card-wf w-100 mb-4">
            <div class="card-body p-3">
                <form action="pelanggan.php" method="GET" class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                    <div class="input-group" style="max-width: 400px;">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="Cari nama, nomor telepon, atau plat..." value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn btn-accent-wf">Cari</button>
                    </div>
                    <?php if (!empty($search)): ?>
                        <a href="pelanggan.php" class="btn btn-sm btn-outline-secondary">Reset Pencarian</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Tabel Pelanggan -->
        <div class="card-wf w-100">
            <div class="card-header">
                <h5 class="card-title">
                    <i class="bi bi-people text-primary"></i> Daftar Member & Pelanggan (<?= count($pelangganList) ?> orang)
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive w-100">
                    <table class="table table-wf mb-0">
                        <thead>
                            <tr>
                                <th>Nama Pelanggan</th>
                                <th>Kontak WhatsApp</th>
                                <th>Kendaraan Terdaftar</th>
                                <th class="text-center">Kunjungan</th>
                                <th class="text-center">Poin Loyalty</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pelangganList)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <i class="bi bi-person-x fs-1 text-secondary opacity-50 d-block mb-2"></i>
                                        Tidak ada data pelanggan yang sesuai dengan pencarian.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pelangganList as $pel): ?>
                                    <tr>
                                        <td>
                                            <a href="pelanggan_detail.php?id=<?= $pel['id_pelanggan'] ?>" class="fw-bold text-dark text-decoration-none">
                                                <?= htmlspecialchars($pel['nama_pelanggan']) ?>
                                            </a>
                                            <?php if (!empty($pel['alamat'])): ?>
                                                <div class="text-muted text-xs"><?= htmlspecialchars(mb_strimwidth($pel['alamat'], 0, 40, '...')) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="https://wa.me/<?= cleanPhone($pel['no_telepon']) ?>" target="_blank" class="badge bg-success-subtle text-success border border-success text-decoration-none">
                                                <i class="bi bi-whatsapp me-1"></i><?= htmlspecialchars($pel['no_telepon']) ?>
                                            </a>
                                        </td>
                                        <td>
                                            <?php if ($pel['total_kendaraan'] > 0): ?>
                                                <span class="badge bg-dark small"><?= $pel['total_kendaraan'] ?> Unit</span>
                                                <div class="text-xs text-muted mt-1 text-truncate">
                                                    <?= htmlspecialchars($pel['daftar_kendaraan']) ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted border">Belum ada</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="fw-bold text-primary"><?= $pel['total_kunjungan'] ?>x</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-success px-2 py-1">
                                                <i class="bi bi-gift-fill me-1"></i><?= number_format($pel['poin_member']) ?> Poin
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-1">
                                                <a href="pelanggan_detail.php?id=<?= $pel['id_pelanggan'] ?>" class="btn btn-sm btn-outline-primary" title="Detail Riwayat Pelanggan">
                                                    <i class="bi bi-eye"></i> Detail
                                                </a>
                                                <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#modalEditPelanggan<?= $pel['id_pelanggan'] ?>" title="Edit Data">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                            </div>

                                            <!-- Modal Edit Pelanggan -->
                                            <div class="modal fade text-start" id="modalEditPelanggan<?= $pel['id_pelanggan'] ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content">
                                                        <form action="pelanggan.php" method="POST">
                                                            <?= csrfField() ?>
                                                            <input type="hidden" name="action" value="edit_pelanggan">
                                                            <input type="hidden" name="id_pelanggan" value="<?= $pel['id_pelanggan'] ?>">

                                                            <div class="modal-header">
                                                                <h5 class="modal-title fw-bold">Edit Pelanggan</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-semibold">Nama Lengkap *</label>
                                                                    <input type="text" name="nama_pelanggan" class="form-control" value="<?= htmlspecialchars($pel['nama_pelanggan']) ?>" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-semibold">Nomor WhatsApp *</label>
                                                                    <input type="tel" name="no_telepon" class="form-control" value="<?= htmlspecialchars($pel['no_telepon']) ?>" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-semibold">Alamat Lengkap</label>
                                                                    <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($pel['alamat'] ?? '') ?></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary-wf">Simpan Perubahan</button>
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
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>