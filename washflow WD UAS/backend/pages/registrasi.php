<?php
/**
 * WashFlow - Registrasi Kendaraan Baru (Check-in Antrean)
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole(['admin', 'kasir'], BASE_URL . 'login.php');

$pageTitle = 'Pendaftaran Kendaraan Baru';
$pdo = getDBConnection();
$currentUser = currentUser();
$errorMsg = '';

// Ambil paket layanan aktif
$layananList = $pdo->query("SELECT * FROM layanan WHERE status = 'aktif' ORDER BY jenis_kendaraan ASC, nama_layanan ASC")->fetchAll();

// Ambil daftar petugas pencuci aktif
$pencuciList = $pdo->query("SELECT id_user, nama_lengkap FROM users WHERE role = 'pencuci' AND status = 'aktif' ORDER BY nama_lengkap ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrf();

    $namaPelanggan = trim($_POST['nama_pelanggan'] ?? '');
    $noTelepon = cleanPhone($_POST['no_telepon'] ?? '');
    $platNomor = strtoupper(trim($_POST['plat_nomor'] ?? ''));
    $jenisKendaraan = $_POST['jenis_kendaraan'] ?? 'Mobil';
    $merek = trim($_POST['merek'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $warna = trim($_POST['warna'] ?? '');
    $idLayanan = (int)($_POST['id_layanan'] ?? 0);
    $idPencuci = !empty($_POST['id_pencuci']) ? (int)$_POST['id_pencuci'] : null;
    $catatan = trim($_POST['catatan'] ?? '');

    // Validasi Form
    if (empty($namaPelanggan) || empty($noTelepon) || empty($platNomor) || empty($merek) || empty($idLayanan)) {
        $errorMsg = 'Harap lengkapi semua kolom wajib bertanda bintang (*).';
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Ambil Data Layanan
            $stmtLay = $pdo->prepare("SELECT * FROM layanan WHERE id_layanan = ? AND status = 'aktif' LIMIT 1");
            $stmtLay->execute([$idLayanan]);
            $layanan = $stmtLay->fetch();

            if (!$layanan) {
                throw new Exception("Paket layanan yang dipilih tidak valid atau sudah nonaktif.");
            }

            $hargaLayanan = (float)$layanan['harga'];

            // 2. Cek atau Buat Data Pelanggan (Cegah Duplikasi)
            $stmtPel = $pdo->prepare("SELECT id_pelanggan FROM pelanggan WHERE no_telepon = ? LIMIT 1");
            $stmtPel->execute([$noTelepon]);
            $idPelanggan = $stmtPel->fetchColumn();

            if ($idPelanggan) {
                $stmtUpdatePel = $pdo->prepare("UPDATE pelanggan SET nama_pelanggan = ?, total_kunjungan = total_kunjungan + 1 WHERE id_pelanggan = ?");
                $stmtUpdatePel->execute([$namaPelanggan, $idPelanggan]);
            } else {
                $stmtInsertPel = $pdo->prepare("INSERT INTO pelanggan (nama_pelanggan, no_telepon, total_kunjungan) VALUES (?, ?, 1)");
                $stmtInsertPel->execute([$namaPelanggan, $noTelepon]);
                $idPelanggan = $pdo->lastInsertId();
            }

            // 3. Cek atau Buat Data Kendaraan (Cegah Duplikasi Plat Nomor)
            $stmtKen = $pdo->prepare("SELECT id_kendaraan FROM kendaraan WHERE plat_nomor = ? LIMIT 1");
            $stmtKen->execute([$platNomor]);
            $idKendaraan = $stmtKen->fetchColumn();

            if ($idKendaraan) {
                $stmtUpdateKen = $pdo->prepare("UPDATE kendaraan SET id_pelanggan = ?, jenis_kendaraan = ?, merek = ?, model = ?, warna = ? WHERE id_kendaraan = ?");
                $stmtUpdateKen->execute([$idPelanggan, $jenisKendaraan, $merek, $model, $warna, $idKendaraan]);
            } else {
                $stmtInsertKen = $pdo->prepare("INSERT INTO kendaraan (id_pelanggan, plat_nomor, jenis_kendaraan, merek, model, warna) VALUES (?, ?, ?, ?, ?, ?)");
                $stmtInsertKen->execute([$idPelanggan, $platNomor, $jenisKendaraan, $merek, $model, $warna]);
                $idKendaraan = $pdo->lastInsertId();
            }

            // 4. Buat Kode Antrean dan Kode Transaksi Otomatis
            $kodeAntrean = generateKodeAntrean($pdo);
            $kodeTransaksi = generateKodeTransaksi($pdo);

            // 5. Masukkan Transaksi Baru ke Database
            $stmtTrx = $pdo->prepare("
                INSERT INTO transaksi (
                    kode_transaksi, kode_antrean, id_pelanggan, id_kendaraan, id_kasir,
                    waktu_masuk, status_pencucian, status_pembayaran, total_biaya, total_bayar, catatan
                ) VALUES (
                    ?, ?, ?, ?, ?, NOW(), 'Menunggu', 'Belum Lunas', ?, ?, ?
                )
            ");
            $stmtTrx->execute([
                $kodeTransaksi,
                $kodeAntrean,
                $idPelanggan,
                $idKendaraan,
                $currentUser['id_user'],
                $hargaLayanan,
                $hargaLayanan,
                $catatan
            ]);
            $idTransaksi = $pdo->lastInsertId();

            // 6. Masukkan Rincian Layanan ke Detail Transaksi
            $stmtDetail = $pdo->prepare("
                INSERT INTO detail_transaksi (id_transaksi, id_layanan, nama_layanan, harga, jumlah, subtotal)
                VALUES (?, ?, ?, ?, 1, ?)
            ");
            $stmtDetail->execute([
                $idTransaksi,
                $layanan['id_layanan'],
                $layanan['nama_layanan'],
                $hargaLayanan,
                $hargaLayanan
            ]);

            // 7. Tugaskan Petugas Pencuci Jika Dipilih
            if ($idPencuci) {
                $stmtTugas = $pdo->prepare("INSERT INTO penugasan_pencuci (id_transaksi, id_pencuci) VALUES (?, ?)");
                $stmtTugas->execute([$idTransaksi, $idPencuci]);
            }

            // 8. Log Aktivitas
            logAktivitas($pdo, $currentUser['id_user'], 'Pendaftaran Kendaraan', "Mendaftarkan kendaraan {$platNomor} ke antrean {$kodeAntrean}");

            $pdo->commit();

            setFlash('success', "Kendaraan berhasil didaftarkan! Kode Antrean: {$kodeAntrean}");
            header('Location: ' . BASE_URL . 'pages/antrean.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errorMsg = 'Gagal menyimpan transaksi: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper" class="w-100 min-w-0">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content" class="w-100 min-w-0">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">Pendaftaran Kendaraan Baru</h3>
                <p class="text-muted small mb-0">Input data kendaraan masuk untuk mendapatkan kode antrean otomatis.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>pages/antrean.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Antrean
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

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card-wf">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="bi bi-pencil-square text-primary"></i> Form Registrasi Antrean
                        </h5>
                        <span class="text-muted small">* Wajib diisi</span>
                    </div>
                    <div class="card-body">
                        <form action="registrasi.php" method="POST" id="formRegistrasi">
                            <?= csrfField() ?>

                            <!-- Bagian 1: Data Pelanggan -->
                            <h6 class="fw-bold text-primary mb-3 border-bottom pb-2">
                                <i class="bi bi-person me-1"></i> 1. Informasi Pelanggan
                            </h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Nama Lengkap Pelanggan *</label>
                                    <input type="text" name="nama_pelanggan" id="nama_pelanggan" class="form-control" placeholder="Contoh: Rian Pratama" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Nomor WhatsApp / Telepon *</label>
                                    <input type="tel" name="no_telepon" id="no_telepon" class="form-control" placeholder="Contoh: 08123456789" required>
                                    <div class="form-text small">Nomor HP digunakan untuk cek riwayat dan poin loyalty.</div>
                                </div>
                            </div>

                            <!-- Bagian 2: Data Kendaraan -->
                            <h6 class="fw-bold text-primary mb-3 border-bottom pb-2">
                                <i class="bi bi-car-front me-1"></i> 2. Informasi Kendaraan
                            </h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Plat Nomor Kendaraan *</label>
                                    <input type="text" name="plat_nomor" id="plat_nomor" class="form-control input-plat" placeholder="Contoh: B 1234 ABC" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Jenis Kendaraan *</label>
                                    <select name="jenis_kendaraan" id="jenis_kendaraan" class="form-select" required onchange="filterLayananByJenis()">
                                        <option value="Mobil" selected>Mobil</option>
                                        <option value="Motor">Motor</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Merek Kendaraan *</label>
                                    <input type="text" name="merek" class="form-control" placeholder="Contoh: Toyota, Honda, Yamaha" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Model / Tipe Kendaraan</label>
                                    <input type="text" name="model" class="form-control" placeholder="Contoh: Avanza, PCX 160, HR-V">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Warna Kendaraan</label>
                                    <input type="text" name="warna" class="form-control" placeholder="Contoh: Hitam, Putih, Abu-abu">
                                </div>
                            </div>

                            <!-- Bagian 3: Layanan & Petugas -->
                            <h6 class="fw-bold text-primary mb-3 border-bottom pb-2">
                                <i class="bi bi-card-checklist me-1"></i> 3. Paket Layanan & Penugasan
                            </h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-12">
                                    <label class="form-label small fw-semibold">Pilih Paket Layanan *</label>
                                    <select name="id_layanan" id="id_layanan" class="form-select form-select-lg" required onchange="onLayananChanged()">
                                        <option value="" data-harga="0" data-durasi="0">-- Pilih Paket Cuci --</option>
                                        <?php foreach ($layananList as $lay): ?>
                                            <option value="<?= $lay['id_layanan'] ?>"
                                                    data-jenis="<?= htmlspecialchars($lay['jenis_kendaraan']) ?>"
                                                    data-harga="<?= (float)$lay['harga'] ?>"
                                                    data-durasi="<?= (int)$lay['estimasi_durasi'] ?>">
                                                <?= htmlspecialchars($lay['nama_layanan']) ?> [<?= htmlspecialchars($lay['jenis_kendaraan']) ?>] — <?= formatRupiah($lay['harga']) ?> (± <?= (int)$lay['estimasi_durasi'] ?> mnt)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Harga Layanan (Otomatis)</label>
                                    <input type="text" id="displayHarga" class="form-control bg-light fw-bold text-primary fs-5" value="Rp 0" readonly>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Estimasi Durasi (Otomatis)</label>
                                    <input type="text" id="displayDurasi" class="form-control bg-light fw-semibold" value="0 menit" readonly>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Tugaskan Pencuci (Opsional)</label>
                                    <select name="id_pencuci" class="form-select">
                                        <option value="">-- Alokasikan Nanti --</option>
                                        <?php foreach ($pencuciList as $wash): ?>
                                            <option value="<?= $wash['id_user'] ?>">
                                                <?= htmlspecialchars($wash['nama_lengkap']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Catatan Khusus Pelanggan</label>
                                    <input type="text" name="catatan" class="form-control" placeholder="Contoh: Fokus bersihkan jok depan, velg berdebu">
                                </div>
                            </div>

                            <!-- Tombol Aksi Simpan & Reset -->
                            <div class="d-flex gap-3 pt-3 border-top">
                                <button type="submit" class="btn btn-primary-wf px-4 py-2 fs-6">
                                    <i class="bi bi-save2-fill me-1"></i> Simpan & Daftarkan Antrean
                                </button>
                                <button type="reset" class="btn btn-light border px-4 py-2" onclick="resetFormCustom()">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Form
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Petunjuk & Info Samping -->
            <div class="col-lg-4">
                <div class="card-wf mb-3">
                    <div class="card-header bg-light">
                        <h6 class="card-title text-dark fs-6">
                            <i class="bi bi-info-circle-fill text-info"></i> Ketentuan Antrean
                        </h6>
                    </div>
                    <div class="card-body small text-muted">
                        <ul class="ps-3 mb-0">
                            <li class="mb-2">Setiap pendaftaran otomatis menghasilkan <strong>Kode Antrean Unik</strong> (contoh: <code>Q-<?= date('Ymd') ?>-001</code>).</li>
                            <li class="mb-2">Harga layanan otomatis terisi dari konfigurasi database paket yang aktif.</li>
                            <li class="mb-2">Jika pelanggan sudah pernah berkunjung sebelumnya, data riwayat kunjungan dan saldo poin member akan otomatis terhubung.</li>
                            <li>Pelanggan dapat melacak status pencucian kendaraannya secara langsung via QR Code pada nota struk.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
function onLayananChanged() {
    const select = document.getElementById('id_layanan');
    const selectedOption = select.options[select.selectedIndex];

    const harga = parseFloat(selectedOption?.getAttribute('data-harga') || 0);
    const durasi = parseInt(selectedOption?.getAttribute('data-durasi') || 0, 10);

    document.getElementById('displayHarga').value = typeof formatRupiahJs === 'function'
        ? formatRupiahJs(harga)
        : 'Rp ' + harga.toLocaleString('id-ID');
    document.getElementById('displayDurasi').value = durasi > 0 ? (durasi + ' menit') : '-';
}

function filterLayananByJenis() {
    const jenis = document.getElementById('jenis_kendaraan').value;
    const select = document.getElementById('id_layanan');
    const options = select.options;

    for (let i = 0; i < options.length; i++) {
        const opt = options[i];
        const optJenis = opt.getAttribute('data-jenis');
        if (!optJenis) continue;
        opt.hidden = (optJenis !== jenis);
    }

    if (select.selectedIndex > 0 && options[select.selectedIndex].hidden) {
        select.selectedIndex = 0;
        onLayananChanged();
    }
}

function resetFormCustom() {
    setTimeout(() => {
        filterLayananByJenis();
        onLayananChanged();
    }, 0);
}

document.addEventListener('DOMContentLoaded', function () {
    filterLayananByJenis();
    onLayananChanged();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>  