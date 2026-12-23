<?php
/**
 * WashFlow - Manajemen Paket Layanan & Harga (Admin)
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('admin');

$pageTitle = 'Kelola Layanan & Harga';
$pdo = getDBConnection();
$currentUser = currentUser();

// Tangani Tambah, Edit, & Ubah Status (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrf();
    $action = $_POST['action'];

    if ($action === 'tambah_layanan') {
        $nama = trim($_POST['nama_layanan'] ?? '');
        $jenis = $_POST['jenis_kendaraan'] ?? 'Semua';
        $harga = (float)($_POST['harga'] ?? 0);
        $durasi = (int)($_POST['estimasi_durasi'] ?? 30);
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $status = $_POST['status'] ?? 'aktif';

        if (!empty($nama) && $harga > 0) {
            $stmt = $pdo->prepare("INSERT INTO layanan (nama_layanan, jenis_kendaraan, harga, estimasi_durasi, deskripsi, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $jenis, $harga, $durasi, $deskripsi, $status]);
            logAktivitas($pdo, $currentUser['id_user'], 'Tambah Layanan', "Menambahkan paket layanan: {$nama} (" . formatRupiah($harga) . ")");
            setFlash('success', "Paket layanan {$nama} berhasil ditambahkan!");
        }
    } elseif ($action === 'edit_layanan') {
        $idLay = (int)($_POST['id_layanan'] ?? 0);
        $nama = trim($_POST['nama_layanan'] ?? '');
        $jenis = $_POST['jenis_kendaraan'] ?? 'Semua';
        $harga = (float)($_POST['harga'] ?? 0);
        $durasi = (int)($_POST['estimasi_durasi'] ?? 30);
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $status = $_POST['status'] ?? 'aktif';

        if ($idLay > 0 && !empty($nama) && $harga > 0) {
            $stmt = $pdo->prepare("UPDATE layanan SET nama_layanan = ?, jenis_kendaraan = ?, harga = ?, estimasi_durasi = ?, deskripsi = ?, status = ? WHERE id_layanan = ?");
            $stmt->execute([$nama, $jenis, $harga, $durasi, $deskripsi, $status, $idLay]);
            logAktivitas($pdo, $currentUser['id_user'], 'Edit Layanan', "Mengubah paket layanan ID #{$idLay} ({$nama})");
            setFlash('success', "Paket layanan {$nama} berhasil diperbarui!");
        }
    } elseif ($action === 'toggle_status') {
        $idLay = (int)($_POST['id_layanan'] ?? 0);
        $statusBaru = $_POST['status_baru'] === 'aktif' ? 'aktif' : 'nonaktif';

        if ($idLay > 0) {
            $stmt = $pdo->prepare("UPDATE layanan SET status = ? WHERE id_layanan = ?");
            $stmt->execute([$statusBaru, $idLay]);
            logAktivitas($pdo, $currentUser['id_user'], 'Ubah Status Layanan', "Mengubah status layanan ID #{$idLay} menjadi {$statusBaru}");
            setFlash('success', "Status paket layanan berhasil diubah menjadi {$statusBaru}.");
        }
    }

    header('Location: ' . BASE_URL . 'pages/layanan.php');
    exit;
}

// Ambil semua daftar layanan
$layananList = $pdo->query("SELECT * FROM layanan ORDER BY jenis_kendaraan ASC, harga ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">Kelola Layanan & Harga</h3>
                <p class="text-muted small mb-0">Atur paket pencucian, tarif harga kendaraan, durasi kerja, dan status aktif.</p>
            </div>
            <div>
                <button type="button" class="btn btn-primary-wf" data-bs-toggle="modal" data-bs-target="#modalTambahLayanan">
                    <i class="bi bi-plus-circle-fill me-1"></i> Tambah Paket Layanan
                </button>
            </div>
        </div>

        <?= renderFlashAlert() ?>

        <div class="card-wf">
            <div class="card-header">
                <h5 class="card-title">
                    <i class="bi bi-tags text-primary"></i> Daftar Paket Cuci Kendaraan (<?= count($layananList) ?> paket)
                </h5>
                <div class="input-group input-group-sm" style="max-width: 250px;">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" placeholder="Cari paket layanan..." data-table-search="#tableLayanan">
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-wf mb-0" id="tableLayanan">
                        <thead>
                            <tr>
                                <th>Nama Paket Layanan</th>
                                <th>Jenis Kendaraan</th>
                                <th>Harga Layanan</th>
                                <th>Estimasi Durasi</th>
                                <th>Deskripsi</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($layananList)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-5">Belum ada paket layanan tersimpan.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($layananList as $lay): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($lay['nama_layanan']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge <?= match($lay['jenis_kendaraan']) { 'Mobil' => 'bg-info text-dark', 'Motor' => 'bg-warning text-dark', default => 'bg-secondary' } ?>">
                                                <?= htmlspecialchars($lay['jenis_kendaraan']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="fw-bold fs-6 text-primary"><?= formatRupiah($lay['harga']) ?></span>
                                        </td>
                                        <td>
                                            <span class="small fw-semibold text-muted"><i class="bi bi-clock me-1"></i><?= $lay['estimasi_durasi'] ?> menit</span>
                                        </td>
                                        <td>
                                            <div class="small text-muted" style="max-width: 260px;"><?= htmlspecialchars($lay['deskripsi'] ?? '-') ?></div>
                                        </td>
                                        <td>
                                            <?php if ($lay['status'] === 'aktif'): ?>
                                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Aktif</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><i class="bi bi-slash-circle me-1"></i>Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-1">
                                                <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#modalEditLayanan<?= $lay['id_layanan'] ?>" title="Edit Paket">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>

                                                <!-- Toggle Aktif/Nonaktif -->
                                                <form action="layanan.php" method="POST" class="d-inline">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="id_layanan" value="<?= $lay['id_layanan'] ?>">
                                                    <input type="hidden" name="status_baru" value="<?= $lay['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                                                    <button type="submit" class="btn btn-sm <?= $lay['status'] === 'aktif' ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= $lay['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>" data-confirm="Yakin ingin <?= $lay['status'] === 'aktif' ? 'menonaktifkan' : 'mengaktifkan' ?> paket <?= htmlspecialchars($lay['nama_layanan']) ?>?">
                                                        <i class="bi <?= $lay['status'] === 'aktif' ? 'bi-power' : 'bi-check-lg' ?>"></i>
                                                    </button>
                                                </form>
                                            </div>

                                            <!-- Modal Edit Layanan -->
                                            <div class="modal fade text-start" id="modalEditLayanan<?= $lay['id_layanan'] ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content">
                                                        <form action="layanan.php" method="POST">
                                                            <?= csrfField() ?>
                                                            <input type="hidden" name="action" value="edit_layanan">
                                                            <input type="hidden" name="id_layanan" value="<?= $lay['id_layanan'] ?>">

                                                            <div class="modal-header">
                                                                <h5 class="modal-title fw-bold">Edit Paket Layanan</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-semibold">Nama Layanan *</label>
                                                                    <input type="text" name="nama_layanan" class="form-control" value="<?= htmlspecialchars($lay['nama_layanan']) ?>" required>
                                                                </div>
                                                                <div class="row g-2 mb-3">
                                                                    <div class="col-6">
                                                                        <label class="form-label small fw-semibold">Jenis Kendaraan *</label>
                                                                        <select name="jenis_kendaraan" class="form-select" required>
                                                                            <option value="Mobil" <?= $lay['jenis_kendaraan'] === 'Mobil' ? 'selected' : '' ?>>Mobil</option>
                                                                            <option value="Motor" <?= $lay['jenis_kendaraan'] === 'Motor' ? 'selected' : '' ?>>Motor</option>
                                                                            <option value="Semua" <?= $lay['jenis_kendaraan'] === 'Semua' ? 'selected' : '' ?>>Semua</option>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <label class="form-label small fw-semibold">Estimasi Durasi (Menit) *</label>
                                                                        <input type="number" name="estimasi_durasi" class="form-control" value="<?= $lay['estimasi_durasi'] ?>" min="5" required>
                                                                    </div>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-semibold">Tarif / Harga (Rp) *</label>
                                                                    <input type="number" name="harga" class="form-control" value="<?= (int)$lay['harga'] ?>" min="1000" step="1000" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-semibold">Deskripsi Layanan</label>
                                                                    <textarea name="deskripsi" class="form-control" rows="2"><?= htmlspecialchars($lay['deskripsi'] ?? '') ?></textarea>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-semibold">Status Paket *</label>
                                                                    <select name="status" class="form-select">
                                                                        <option value="aktif" <?= $lay['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                                                        <option value="nonaktif" <?= $lay['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                                                    </select>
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

    <!-- Modal Tambah Layanan Baru -->
    <div class="modal fade" id="modalTambahLayanan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="layanan.php" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="tambah_layanan">

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-plus-circle text-primary me-1"></i> Tambah Paket Layanan Baru
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Paket Layanan *</label>
                            <input type="text" name="nama_layanan" class="form-control" placeholder="Contoh: Cuci Salju Hidrolik" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Jenis Kendaraan *</label>
                                <select name="jenis_kendaraan" class="form-select" required>
                                    <option value="Mobil" selected>Mobil</option>
                                    <option value="Motor">Motor</option>
                                    <option value="Semua">Semua</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Estimasi Durasi (Menit) *</label>
                                <input type="number" name="estimasi_durasi" class="form-control" value="30" min="5" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tarif / Harga Layanan (Rp) *</label>
                            <input type="number" name="harga" class="form-control" placeholder="Contoh: 50000" min="1000" step="1000" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Deskripsi Cakupan Layanan</label>
                            <textarea name="deskripsi" class="form-control" rows="2" placeholder="Fasilitas cuci yang didapatkan konsumen..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Status *</label>
                            <select name="status" class="form-select">
                                <option value="aktif" selected>Aktif (Dapat dipilih pelanggan)</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary-wf">Simpan Paket</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
