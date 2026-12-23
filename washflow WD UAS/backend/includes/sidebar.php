<?php
/**
 * WashFlow - Sidebar Navigation Component
 */
$currentPage = basename($_SERVER['PHP_SELF']);
$currentUser = currentUser();
$isAdmin = hasRole('admin');
$roleLabel = $isAdmin ? 'Administrator' : 'Kasir';
$brandUrl = $isAdmin ? (BASE_URL . 'pages/dashboard.php') : (BASE_URL . 'pages/transaksi.php');
$displayName = $currentUser['nama_lengkap'] ?? $roleLabel;
$avatarInitial = strtoupper(substr(trim($displayName), 0, 1)) ?: ($isAdmin ? 'A' : 'K');
?>
<aside id="sidebar">
    <!-- Brand Header -->
    <div class="sidebar-brand">
        <a href="<?= htmlspecialchars($brandUrl) ?>" class="brand-logo">
            <i class="bi bi-water text-info fs-3"></i>
            <span class="brand-text">Wash<span>Flow</span></span>
        </a>
    </div>

    <!-- Menu Links -->
    <div class="sidebar-menu">
        <div class="menu-header">Menu Utama</div>

        <?php if ($isAdmin): ?>
            <a href="<?= BASE_URL ?>pages/dashboard.php" class="nav-link <?= ($currentPage === 'dashboard.php') ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span class="nav-text">Dashboard</span>
            </a>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>pages/antrean.php" class="nav-link <?= ($currentPage === 'antrean.php') ? 'active' : '' ?>">
            <i class="bi bi-list-task"></i>
            <span class="nav-text">Antrean Kendaraan</span>
        </a>

        <div class="menu-header">Operasional & Kasir</div>

        <a href="<?= BASE_URL ?>pages/registrasi.php" class="nav-link <?= ($currentPage === 'registrasi.php') ? 'active' : '' ?>">
            <i class="bi bi-plus-circle-dotted"></i>
            <span class="nav-text">Input Kendaraan Baru</span>
        </a>

        <a href="<?= BASE_URL ?>pages/pembayaran.php" class="nav-link <?= ($currentPage === 'pembayaran.php') ? 'active' : '' ?>">
            <i class="bi bi-cash-coin"></i>
            <span class="nav-text">Kasir & Pembayaran</span>
        </a>

        <a href="<?= BASE_URL ?>pages/pelanggan.php" class="nav-link <?= ($currentPage === 'pelanggan.php' || $currentPage === 'pelanggan_detail.php') ? 'active' : '' ?>">
            <i class="bi bi-people"></i>
            <span class="nav-text">Pelanggan & Unit</span>
        </a>

        <a href="<?= BASE_URL ?>pages/transaksi.php" class="nav-link <?= ($currentPage === 'transaksi.php' || $currentPage === 'transaksi_detail.php') ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i>
            <span class="nav-text">Riwayat Transaksi</span>
        </a>

        <?php if ($isAdmin): ?>
            <div class="menu-header">Laporan & Pengaturan</div>

            <a href="<?= BASE_URL ?>pages/laporan.php" class="nav-link <?= ($currentPage === 'laporan.php') ? 'active' : '' ?>">
                <i class="bi bi-graph-up-arrow"></i>
                <span class="nav-text">Laporan Pendapatan</span>
            </a>

            <a href="<?= BASE_URL ?>pages/layanan.php" class="nav-link <?= ($currentPage === 'layanan.php') ? 'active' : '' ?>">
                <i class="bi bi-tags"></i>
                <span class="nav-text">Paket Layanan</span>
            </a>

            <a href="<?= BASE_URL ?>pages/poin.php" class="nav-link <?= ($currentPage === 'poin.php') ? 'active' : '' ?>">
                <i class="bi bi-gift"></i>
                <span class="nav-text">Program Member Poin</span>
            </a>

            <a href="<?= BASE_URL ?>pages/log_aktivitas.php" class="nav-link <?= ($currentPage === 'log_aktivitas.php') ? 'active' : '' ?>">
                <i class="bi bi-journal-text"></i>
                <span class="nav-text">Log Aktivitas</span>
            </a>
        <?php endif; ?>

        <div class="menu-header">Portal Pelanggan</div>
        <a href="<?= BASE_URL ?>cek-status.php" target="_blank" class="nav-link">
            <i class="bi bi-qr-code-scan"></i>
            <span class="nav-text">Cek Status Publik <i class="bi bi-box-arrow-up-right ms-1 text-xs opacity-75"></i></span>
        </a>
    </div>

    <!-- Footer Profile & Logout -->
    <div class="sidebar-footer d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2 overflow-hidden">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; font-weight: 600;">
                <?= htmlspecialchars($avatarInitial) ?>
            </div>
            <div class="overflow-hidden">
                <div class="fw-bold text-white text-truncate" style="font-size: 0.85rem;"><?= htmlspecialchars($displayName) ?></div>
                <div class="text-xs text-info"><?= htmlspecialchars($roleLabel) ?></div>
            </div>
        </div>
        <a href="<?= BASE_URL ?>logout.php" class="btn btn-sm btn-outline-light border-0" data-bs-toggle="tooltip" title="Keluar / Logout" data-confirm="Yakin ingin keluar dari akun?">
            <i class="bi bi-box-arrow-right fs-5"></i>
        </a>
    </div>
</aside>