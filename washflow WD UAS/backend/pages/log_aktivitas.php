<?php
/**
 * WashFlow - Log Aktivitas Pengguna (Audit Trail)
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('admin');

$pageTitle = 'Log Aktivitas';
$pdo = getDBConnection();

// Ambil riwayat log aktivitas
$stmt = $pdo->query("
    SELECT 
        l.*,
        u.nama_lengkap,
        u.username,
        u.role
    FROM log_aktivitas l
    LEFT JOIN users u ON l.id_user = u.id_user
    ORDER BY l.id_log DESC
    LIMIT 150
");
$logs = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">Log Aktivitas Sistem</h3>
                <p class="text-muted small mb-0">Catatan audit riwayat tindakan pengguna, login, kasir, dan pembatalan transaksi.</p>
            </div>
            <div>
                <button type="button" class="btn btn-light border btn-sm" onclick="location.reload()">
                    <i class="bi bi-arrow-clockwise me-1"></i> Refresh Log
                </button>
            </div>
        </div>

        <div class="card-wf">
            <div class="card-header">
                <h5 class="card-title">
                    <i class="bi bi-journal-text text-primary"></i> 150 Log Aktivitas Terbaru
                </h5>
                <div class="input-group input-group-sm" style="max-width: 250px;">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" placeholder="Cari di tabel..." data-table-search="#tableLog">
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-wf mb-0" id="tableLog">
                        <thead>
                            <tr>
                                <th style="width: 170px;">Waktu & Tanggal</th>
                                <th style="width: 200px;">Pengguna</th>
                                <th style="width: 160px;">Aksi</th>
                                <th>Keterangan Aktivitas</th>
                                <th style="width: 130px;">IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-5">Belum ada aktivitas tercatat.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td>
                                            <div class="small fw-semibold"><?= date('d/m/Y', strtotime($log['created_at'])) ?></div>
                                            <div class="text-muted text-xs"><?= date('H:i:s', strtotime($log['created_at'])) ?> WIB</div>
                                        </td>
                                        <td>
                                            <?php if (!empty($log['nama_lengkap'])): ?>
                                                <div class="fw-semibold text-dark small"><?= htmlspecialchars($log['nama_lengkap']) ?></div>
                                                <div class="text-muted text-xs">@<?= htmlspecialchars($log['username']) ?> (<?= $log['role'] ?>)</div>
                                            <?php else: ?>
                                                <span class="text-muted small">Sistem / Anonim</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <?= htmlspecialchars($log['aksi']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="small text-dark"><?= htmlspecialchars($log['keterangan']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary-subtle text-secondary small font-monospace">
                                                <?= htmlspecialchars($log['ip_address'] ?? '127.0.0.1') ?>
                                            </span>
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
