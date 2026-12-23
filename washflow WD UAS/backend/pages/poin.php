<?php
/**
 * WashFlow - Pengaturan Program Member & Riwayat Poin
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('admin');

$pageTitle = 'Program Member & Poin';
$pdo = getDBConnection();
$currentUser = currentUser();

// Update Konfigurasi Aturan Poin (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'simpan_aturan') {
    validateCsrf();

    $poinPerKelipatan = max(1000, (float)($_POST['poin_per_kelipatan'] ?? 10000));
    $nilaiTukarPoin = max(100, (float)($_POST['nilai_tukar_poin'] ?? 1000));
    $minimalBelanja = max(0, (float)($_POST['minimal_belanja_poin'] ?? 30000));

    setPengaturan($pdo, 'poin_per_kelipatan', $poinPerKelipatan, 'Nominal transaksi per 1 poin');
    setPengaturan($pdo, 'nilai_tukar_poin', $nilaiTukarPoin, 'Nilai tukar diskon per 1 poin');
    setPengaturan($pdo, 'minimal_belanja_poin', $minimalBelanja, 'Minimal belanja untuk poin');

    logAktivitas($pdo, $currentUser['id_user'], 'Update Aturan Poin', "Memperbarui aturan loyalty poin (Kelipatan: {$poinPerKelipatan}, Nilai Tukar: {$nilaiTukarPoin})");
    setFlash('success', 'Konfigurasi program poin berhasil diperbarui!');
    header('Location: poin.php');
    exit;
}

// Ambil Konfigurasi Terkini
$poinPerKelipatan = (float)getPengaturan($pdo, 'poin_per_kelipatan', 10000);
$nilaiTukarPoin = (float)getPengaturan($pdo, 'nilai_tukar_poin', 1000);
$minimalBelanjaPoin = (float)getPengaturan($pdo, 'minimal_belanja_poin', 30000);

// Ambil Riwayat Mutasi Poin Keseluruhan
$stmt = $pdo->query("
    SELECT 
        rp.*,
        p.nama_pelanggan,
        p.no_telepon,
        t.kode_transaksi
    FROM riwayat_poin rp
    JOIN pelanggan p ON rp.id_pelanggan = p.id_pelanggan
    LEFT JOIN transaksi t ON rp.id_transaksi = t.id_transaksi
    ORDER BY rp.id_riwayat DESC
    LIMIT 100
");
$riwayatPoin = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">Program Member & Poin Loyalty</h3>
                <p class="text-muted small mb-0">Atur skema reward poin pelanggan dan pantau catatan mutasi poin transaksi.</p>
            </div>
        </div>

        <?= renderFlashAlert() ?>

        <div class="row g-4 mb-4">
            <!-- Form Pengaturan Aturan Poin -->
            <div class="col-lg-5">
                <div class="card-wf">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-sliders text-primary"></i> Aturan Konversi Poin
                        </h5>
                    </div>
                    <div class="card-body">
                        <form action="poin.php" method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="simpan_aturan">

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Kelipatan Belanja untuk 1 Poin (Rp) *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">Rp</span>
                                    <input type="number" name="poin_per_kelipatan" class="form-control" value="<?= (int)$poinPerKelipatan ?>" step="1000" min="1000" required>
                                </div>
                                <div class="form-text small">Pelanggan memperoleh 1 poin setiap kelipatan nominal ini.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nilai Diskon per 1 Poin (Rp) *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">Rp</span>
                                    <input type="number" name="nilai_tukar_poin" class="form-control" value="<?= (int)$nilaiTukarPoin ?>" step="100" min="100" required>
                                </div>
                                <div class="form-text small">Nominal potongan harga saat pelanggan menukarkan 1 poin di kasir.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Minimal Belanja Berhak Poin (Rp) *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">Rp</span>
                                    <input type="number" name="minimal_belanja_poin" class="form-control" value="<?= (int)$minimalBelanjaPoin ?>" step="1000" min="0" required>
                                </div>
                                <div class="form-text small">Transaksi di bawah nominal ini tidak memperoleh reward poin.</div>
                            </div>

                            <div class="border rounded p-3 bg-light mb-3 small text-muted">
                                <strong>Simulasi Saat Ini:</strong><br>
                                Belanja <?= formatRupiah(50000) ?> &rarr; Mendapat <strong><?= floor(50000 / $poinPerKelipatan) ?> Poin</strong>.<br>
                                Tukar 10 Poin &rarr; Diskon <strong><?= formatRupiah(10 * $nilaiTukarPoin) ?></strong>.
                            </div>

                            <button type="submit" class="btn btn-primary-wf w-100 py-2">
                                <i class="bi bi-save2 me-1"></i> Simpan Perubahan Aturan
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tabel Riwayat Mutasi Poin -->
            <div class="col-lg-7">
                <div class="card-wf h-100">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-clock-history text-success"></i> Catatan Mutasi Poin Terbaru
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                            <table class="table table-wf mb-0 small">
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Pelanggan</th>
                                        <th class="text-center">Mutasi</th>
                                        <th class="text-center">Saldo</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($riwayatPoin)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">Belum ada riwayat mutasi poin.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($riwayatPoin as $pt): ?>
                                            <tr>
                                                <td class="text-muted"><?= date('d/m/Y H:i', strtotime($pt['created_at'])) ?></td>
                                                <td>
                                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($pt['nama_pelanggan']) ?></div>
                                                    <div class="text-xs text-muted"><?= htmlspecialchars($pt['no_telepon']) ?></div>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($pt['jenis'] === 'masuk'): ?>
                                                        <span class="badge bg-success">+<?= $pt['jumlah_poin'] ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">-<?= $pt['jumlah_poin'] ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center fw-bold">
                                                    <?= number_format($pt['saldo_sesudah']) ?>
                                                </td>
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
        </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
