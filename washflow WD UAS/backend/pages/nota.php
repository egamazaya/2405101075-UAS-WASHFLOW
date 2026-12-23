<?php
/**
 * WashFlow - Nota Transaksi & Struk Thermal dengan QR Code
 */
require_once __DIR__ . '/../includes/auth_check.php';

$idTransaksi = (int)($_GET['id'] ?? 0);
$pdo = getDBConnection();

// Ambil info usaha dari tabel pengaturan
$namaUsaha = getPengaturan($pdo, 'nama_usaha', 'WashFlow Car Wash');
$alamatUsaha = getPengaturan($pdo, 'alamat_usaha', 'Jl. Merdeka Raya No. 88, Jakarta');
$teleponUsaha = getPengaturan($pdo, 'telepon_usaha', '0812-3456-7890');
$footerNota = getPengaturan($pdo, 'footer_nota', 'Terima kasih atas kunjungan Anda. Kendaraan bersih, perjalanan nyaman!');

// Ambil data transaksi lengkap
$stmt = $pdo->prepare("
    SELECT 
        t.*,
        p.nama_pelanggan,
        p.no_telepon,
        k.plat_nomor,
        k.jenis_kendaraan,
        k.merek,
        k.model,
        k.warna,
        u_kasir.nama_lengkap AS nama_kasir,
        u_wash.nama_lengkap AS nama_pencuci,
        pm.nomor_invoice,
        pm.metode_pembayaran,
        pm.jumlah_bayar,
        pm.uang_diterima,
        pm.kembalian,
        pm.waktu_bayar
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN users u_kasir ON t.id_kasir = u_kasir.id_user
    LEFT JOIN penugasan_pencuci pp ON t.id_transaksi = pp.id_transaksi
    LEFT JOIN users u_wash ON pp.id_pencuci = u_wash.id_user
    LEFT JOIN pembayaran pm ON t.id_transaksi = pm.id_transaksi
    WHERE t.id_transaksi = ?
");
$stmt->execute([$idTransaksi]);
$trx = $stmt->fetch();

if (!$trx) {
    setFlash('danger', 'Data transaksi tidak ditemukan.');
    header('Location: ' . BASE_URL . 'pages/antrean.php');
    exit;
}

// Ambil detail layanan
$stmtDet = $pdo->prepare("SELECT * FROM detail_transaksi WHERE id_transaksi = ?");
$stmtDet->execute([$idTransaksi]);
$detailItems = $stmtDet->fetchAll();

// URL untuk QR Code status tracking publik
$publicTrackingUrl = BASE_URL . "cek-status.php?kode=" . urlencode($trx['kode_antrean']);

$pageTitle = 'Nota ' . $trx['kode_antrean'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content">
        <!-- Action Buttons (Disembunyikan saat dicetak) -->
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <div>
                <a href="<?= BASE_URL ?>pages/antrean.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Antrean
                </a>
                <a href="<?= BASE_URL ?>pages/transaksi.php" class="btn btn-outline-secondary btn-sm ms-2">
                    <i class="bi bi-clock-history me-1"></i> Riwayat Transaksi
                </a>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary-wf" onclick="window.print()">
                    <i class="bi bi-printer-fill me-1"></i> Cetak Nota / Struk
                </button>
            </div>
        </div>

        <?= renderFlashAlert() ?>

        <!-- Kertas Nota Struk (Thermal 80mm format) -->
        <div class="receipt-paper receipt-print-area">
            <!-- Header Usaha -->
            <div class="text-center mb-3">
                <div class="fs-4 fw-bold text-dark mb-0"><?= htmlspecialchars($namaUsaha) ?></div>
                <div class="text-xs text-muted"><?= htmlspecialchars($alamatUsaha) ?></div>
                <div class="text-xs text-muted">Telp/WA: <?= htmlspecialchars($teleponUsaha) ?></div>
                <div class="border-bottom border-dark my-2"></div>
            </div>

            <!-- Info Dokumen & Antrean -->
            <table class="w-100 text-xs mb-2" style="font-size: 0.85rem;">
                <tr>
                    <td class="text-muted">Kode Antrean</td>
                    <td class="text-end fw-bold fs-6"><?= htmlspecialchars($trx['kode_antrean']) ?></td>
                </tr>
                <?php if (!empty($trx['nomor_invoice'])): ?>
                    <tr>
                        <td class="text-muted">No. Invoice</td>
                        <td class="text-end"><?= htmlspecialchars($trx['nomor_invoice']) ?></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td class="text-muted">Kode Transaksi</td>
                        <td class="text-end"><?= htmlspecialchars($trx['kode_transaksi']) ?></td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="text-muted">Waktu Masuk</td>
                    <td class="text-end"><?= date('d/m/Y H:i', strtotime($trx['waktu_masuk'])) ?> WIB</td>
                </tr>
                <tr>
                    <td class="text-muted">Kasir / Petugas</td>
                    <td class="text-end"><?= htmlspecialchars($trx['nama_kasir'] ?? 'Kasir Utama') ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Pencuci</td>
                    <td class="text-end"><?= htmlspecialchars($trx['nama_pencuci'] ?? '-') ?></td>
                </tr>
            </table>

            <div class="border-bottom border-dashed border-dark my-2"></div>

            <!-- Info Pelanggan & Kendaraan -->
            <table class="w-100 text-xs mb-2" style="font-size: 0.85rem;">
                <tr>
                    <td class="text-muted">Pelanggan</td>
                    <td class="text-end fw-semibold"><?= htmlspecialchars($trx['nama_pelanggan']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Plat Nomor</td>
                    <td class="text-end fw-bold"><?= htmlspecialchars($trx['plat_nomor']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Kendaraan</td>
                    <td class="text-end"><?= htmlspecialchars($trx['merek'] . ' ' . $trx['model']) ?> (<?= $trx['jenis_kendaraan'] ?>)</td>
                </tr>
            </table>

            <div class="border-bottom border-dark my-2"></div>

            <!-- Rincian Layanan -->
            <table class="w-100 mb-2" style="font-size: 0.85rem;">
                <thead>
                    <tr class="border-bottom">
                        <th class="py-1">Layanan</th>
                        <th class="text-center py-1">Qty</th>
                        <th class="text-end py-1">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detailItems as $item): ?>
                        <tr>
                            <td class="py-1">
                                <strong><?= htmlspecialchars($item['nama_layanan']) ?></strong>
                            </td>
                            <td class="text-center py-1"><?= $item['jumlah'] ?></td>
                            <td class="text-end py-1"><?= formatRupiah($item['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="border-bottom border-dashed border-dark my-2"></div>

            <!-- Kalkulasi Nominal & Pembayaran -->
            <table class="w-100" style="font-size: 0.85rem;">
                <tr>
                    <td>Subtotal:</td>
                    <td class="text-end"><?= formatRupiah($trx['total_biaya']) ?></td>
                </tr>
                <?php if ($trx['diskon'] > 0): ?>
                    <tr>
                        <td>Diskon Promo:</td>
                        <td class="text-end text-danger">- <?= formatRupiah($trx['diskon']) ?></td>
                    </tr>
                <?php endif; ?>
                <?php if ($trx['diskon_poin'] > 0): ?>
                    <tr>
                        <td>Diskon Poin (<?= $trx['poin_digunakan'] ?> poin):</td>
                        <td class="text-end text-danger">- <?= formatRupiah($trx['diskon_poin']) ?></td>
                    </tr>
                <?php endif; ?>
                <tr class="fw-bold border-top border-dark">
                    <td class="py-1 fs-6">TOTAL BAYAR:</td>
                    <td class="text-end py-1 fs-6"><?= formatRupiah($trx['total_bayar']) ?></td>
                </tr>

                <?php if ($trx['status_pembayaran'] === 'Dibayar'): ?>
                    <tr>
                        <td class="text-muted">Metode Bayar:</td>
                        <td class="text-end fw-semibold"><?= htmlspecialchars($trx['metode_pembayaran'] ?? 'Tunai') ?></td>
                    </tr>
                    <?php if (($trx['metode_pembayaran'] ?? '') === 'Tunai'): ?>
                        <tr>
                            <td class="text-muted">Uang Diterima:</td>
                            <td class="text-end"><?= formatRupiah($trx['uang_diterima'] ?? 0) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Kembalian:</td>
                            <td class="text-end"><?= formatRupiah($trx['kembalian'] ?? 0) ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="text-muted">Status:</td>
                        <td class="text-end fw-bold text-success">LUNAS</td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td class="text-muted">Status:</td>
                        <td class="text-end fw-bold text-danger">BELUM LUNAS</td>
                    </tr>
                <?php endif; ?>

                <?php if ($trx['poin_didapat'] > 0): ?>
                    <tr class="border-top border-dashed">
                        <td class="text-success small pt-1"><i class="bi bi-gift-fill me-1"></i>Poin Didapat:</td>
                        <td class="text-end text-success fw-bold pt-1">+<?= $trx['poin_didapat'] ?> Poin</td>
                    </tr>
                <?php endif; ?>
            </table>

            <div class="border-bottom border-dark my-3"></div>

            <!-- QR CODE UNTUK CEK STATUS KENDARAAN PUBLIK -->
            <div class="text-center my-3">
                <div class="small fw-bold mb-1">PINDAI UNTUK CEK STATUS KENDARAAN:</div>
                <div id="receiptQrCode" class="d-flex justify-content-center my-2"></div>
                <div class="text-xs text-muted" style="font-size: 0.72rem;">
                    Arahkan kamera smartphone ke kode QR ini untuk memantau proses cuci kendaraan secara langsung.
                </div>
            </div>

            <!-- Footer Nota -->
            <div class="text-center text-xs text-muted mt-3 pt-2 border-top border-dashed border-dark" style="font-size: 0.75rem;">
                <?= htmlspecialchars($footerNota) ?>
            </div>
        </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const qrContainer = document.getElementById('receiptQrCode');
        if (qrContainer) {
            new QRCode(qrContainer, {
                text: "<?= $publicTrackingUrl ?>",
                width: 120,
                height: 120,
                colorDark: "#000000",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    });
    </script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
