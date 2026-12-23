<?php
/**
 * WashFlow - Form Pendaftaran Kendaraan Khusus Pelanggan (Tanpa Perlu Login)
 * Pelanggan cukup mengisi data kendaraan dan langsung mendapatkan nomor antrean digital
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helper.php';

$pdo = getDBConnection();
$errorMsg = '';
$successKode = '';

// Ambil paket layanan yang aktif dari database
$layananList = $pdo->query("SELECT * FROM layanan WHERE status = 'aktif' ORDER BY jenis_kendaraan ASC, harga ASC")->fetchAll();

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
    $catatan = trim($_POST['catatan'] ?? '');

    if (empty($namaPelanggan) || empty($noTelepon) || empty($platNomor) || empty($merek) || empty($idLayanan)) {
        $errorMsg = 'Mohon lengkapi semua data wajib bertanda bintang (*).';
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Validasi Layanan
            $stmtLay = $pdo->prepare("SELECT * FROM layanan WHERE id_layanan = ? AND status = 'aktif' LIMIT 1");
            $stmtLay->execute([$idLayanan]);
            $layanan = $stmtLay->fetch();

            if (!$layanan) {
                throw new Exception("Paket layanan yang dipilih tidak tersedia.");
            }

            $hargaLayanan = (float)$layanan['harga'];

            // 2. Cek atau Buat Data Pelanggan (Cegah Duplikasi Berdasarkan Nomor Telepon)
            $stmtPel = $pdo->prepare("SELECT id_pelanggan, nama_pelanggan FROM pelanggan WHERE no_telepon = ? LIMIT 1");
            $stmtPel->execute([$noTelepon]);
            $pelangganExist = $stmtPel->fetch();

            if ($pelangganExist) {
                $idPelanggan = $pelangganExist['id_pelanggan'];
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

            // 4. Buat Kode Antrean dan Transaksi Otomatis
            $kodeAntrean = generateKodeAntrean($pdo);
            $kodeTransaksi = generateKodeTransaksi($pdo);

            // 5. Simpan ke Tabel Transaksi
            $stmtTrx = $pdo->prepare("
                INSERT INTO transaksi (
                    kode_transaksi, kode_antrean, id_pelanggan, id_kendaraan,
                    waktu_masuk, status_pencucian, status_pembayaran, total_biaya, total_bayar, catatan
                ) VALUES (
                    ?, ?, ?, ?, NOW(), 'Menunggu', 'Belum Lunas', ?, ?, ?
                )
            ");
            $stmtTrx->execute([
                $kodeTransaksi,
                $kodeAntrean,
                $idPelanggan,
                $idKendaraan,
                $hargaLayanan,
                $hargaLayanan,
                $catatan
            ]);
            $idTransaksi = $pdo->lastInsertId();

            // 6. Simpan Rincian Layanan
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

            // 7. Catat Log Aktivitas
            logAktivitas($pdo, null, 'Pendaftaran Pelanggan', "Pelanggan mandiri {$namaPelanggan} mendaftarkan unit {$platNomor} (Antrean: {$kodeAntrean})");

            $pdo->commit();

            // Alihkan langsung ke halaman pelacakan status dengan pesan sukses
            header('Location: ' . BASE_URL . 'cek-status.php?kode=' . urlencode($kodeAntrean) . '&registered=1');
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $errorMsg = 'Gagal memproses pendaftaran: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Cuci Kendaraan — WashFlow</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🚿</text></svg>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        body {
            background-color: #f8fafc;
            min-height: 100vh;
        }
        .header-hero {
            background: linear-gradient(135deg, #0a192f 0%, #0f2b48 50%, #1a3c61 100%);
            color: #ffffff;
            padding: 3rem 1rem 4rem 1rem;
            text-align: center;
        }
        .card-register {
            margin-top: -2.5rem;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            background: #ffffff;
        }
    </style>
</head>
<body>

<!-- Header Banner Pelanggan -->
<header class="header-hero">
    <div class="container" style="max-width: 720px;">
        <div class="d-inline-flex align-items-center gap-2 mb-2">
            <i class="bi bi-water text-info fs-2"></i>
            <span class="fs-3 fw-bold tracking-tight">Wash<span class="text-info">Flow</span></span>
        </div>
        <h2 class="fw-bold mb-1">Pendaftaran Cuci Kendaraan</h2>
        <p class="text-white text-opacity-75 small mb-0">
            Pelanggan tidak perlu login! Cukup isi data kendaraan Anda di bawah ini untuk mendapatkan nomor antrean langsung.
        </p>
    </div>
</header>

<main class="container mb-5" style="max-width: 720px;">
    <!-- Navigasi Pintas Pelanggan -->
    <div class="d-flex justify-content-between align-items-center mb-3 px-1">
        <a href="cek-status.php" class="btn btn-sm btn-outline-primary bg-white shadow-sm">
            <i class="bi bi-search me-1"></i> Cek Status Antrean Saya
        </a>
        <a href="login.php" class="btn btn-sm btn-light border shadow-sm">
            <i class="bi bi-shield-lock me-1"></i> Area Khusus Admin
        </a>
    </div>

    <div class="card-register p-4 p-sm-4">
        <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i>
                <div><?= htmlspecialchars($errorMsg) ?></div>
            </div>
        <?php endif; ?>

        <form action="daftar.php" method="POST" id="formDaftarPelanggan">
            <?= csrfField() ?>

            <!-- Bagian 1: Data Pemilik / Pelanggan -->
            <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                <span class="badge bg-primary rounded-pill">1</span>
                <h6 class="fw-bold text-dark mb-0">Informasi Pemilik Kendaraan</h6>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Nama Lengkap Anda *</label>
                    <input type="text" name="nama_pelanggan" class="form-control" placeholder="Contoh: Rian Pratama" required autofocus>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Nomor WhatsApp / HP *</label>
                    <input type="tel" name="no_telepon" class="form-control" placeholder="Contoh: 08123456789" required>
                    <div class="form-text small">Nomor WhatsApp untuk akumulasi poin member setia.</div>
                </div>
            </div>

            <!-- Bagian 2: Data Kendaraan -->
            <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                <span class="badge bg-primary rounded-pill">2</span>
                <h6 class="fw-bold text-dark mb-0">Informasi Kendaraan</h6>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Plat Nomor Kendaraan *</label>
                    <input type="text" name="plat_nomor" class="form-control input-plat" placeholder="Contoh: B 1234 ABC" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Jenis Kendaraan *</label>
                    <select name="jenis_kendaraan" id="jenis_kendaraan" class="form-select" required onchange="filterLayanan()">
                        <option value="Mobil" selected>Mobil</option>
                        <option value="Motor">Motor</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Merek Kendaraan *</label>
                    <input type="text" name="merek" class="form-control" placeholder="Contoh: Honda, Toyota, Yamaha" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Model / Tipe Kendaraan</label>
                    <input type="text" name="model" class="form-control" placeholder="Contoh: HR-V, Avanza, PCX 160">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Warna Kendaraan</label>
                    <input type="text" name="warna" class="form-control" placeholder="Contoh: Hitam Metalik, Putih">
                </div>
            </div>

            <!-- Bagian 3: Pilihan Paket Layanan -->
            <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                <span class="badge bg-primary rounded-pill">3</span>
                <h6 class="fw-bold text-dark mb-0">Pilihan Paket Pencucian</h6>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Pilih Paket Layanan yang Diinginkan *</label>
                <select name="id_layanan" id="id_layanan" class="form-select form-select-lg" required onchange="onLayananSelected()">
                    <option value="" data-harga="0" data-durasi="0">-- Pilih Paket Cuci --</option>
                    <?php foreach ($layananList as $lay): ?>
                        <option value="<?= $lay['id_layanan'] ?>" 
                                data-jenis="<?= $lay['jenis_kendaraan'] ?>" 
                                data-harga="<?= (float)$lay['harga'] ?>" 
                                data-durasi="<?= (int)$lay['estimasi_durasi'] ?>"
                                data-desc="<?= htmlspecialchars($lay['deskripsi'] ?? '') ?>">
                            <?= htmlspecialchars($lay['nama_layanan']) ?> [<?= $lay['jenis_kendaraan'] ?>] — <?= formatRupiah($lay['harga']) ?> (± <?= $lay['estimasi_durasi'] ?> menit)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div id="descLayanan" class="small text-muted mt-2 fst-italic"></div>
            </div>

            <!-- Box Ringkasan Tarif -->
            <div class="p-3 bg-light rounded-3 border mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Biaya Layanan:</div>
                        <div class="fs-4 fw-bold text-primary" id="displayBiaya">Rp 0</div>
                    </div>
                    <div class="text-end">
                        <div class="text-muted small">Estimasi Waktu Pengerjaan:</div>
                        <div class="fw-bold text-dark fs-6" id="displayDurasi"><i class="bi bi-clock me-1"></i>-</div>
                    </div>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-semibold">Permintaan / Catatan Tambahan (Opsional)</label>
                <textarea name="catatan" class="form-control" rows="2" placeholder="Contoh: Mohon bersihkan karpet bawah, semir ban lebih tebal..."></textarea>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-accent-wf py-3 fs-5 fw-bold shadow-sm">
                    <i class="bi bi-ticket-perforated-fill me-1"></i> Ambil Nomor Antrean Sekarang
                </button>
            </div>

            <div class="text-center text-muted small mt-3">
                <i class="bi bi-shield-check text-success me-1"></i> Data Anda aman. Pembayaran dilakukan di tempat setelah selesai cuci.
            </div>
        </form>
    </div>
</main>

<script>
function onLayananSelected() {
    const select = document.getElementById('id_layanan');
    const selected = select.options[select.selectedIndex];

    const harga = parseFloat(selected.getAttribute('data-harga') || 0);
    const durasi = parseInt(selected.getAttribute('data-durasi') || 0);
    const desc = selected.getAttribute('data-desc') || '';

    document.getElementById('displayBiaya').textContent = formatRupiahJs(harga);
    document.getElementById('displayDurasi').innerHTML = durasi > 0 ? ('<i class="bi bi-stopwatch text-primary me-1"></i>± ' + durasi + ' menit') : '-';
    document.getElementById('descLayanan').textContent = desc ? ('Fasilitas: ' + desc) : '';
}

function filterLayanan() {
    const jenis = document.getElementById('jenis_kendaraan').value;
    const select = document.getElementById('id_layanan');
    const options = select.options;

    for (let i = 1; i < options.length; i++) {
        const optJenis = options[i].getAttribute('data-jenis');
        if (optJenis === 'Semua' || optJenis === jenis) {
            options[i].style.display = '';
        } else {
            options[i].style.display = 'none';
        }
    }
}

document.addEventListener('DOMContentLoaded', function () {
    filterLayanan();
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
