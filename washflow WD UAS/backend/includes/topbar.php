<?php
/**
 * WashFlow - Top Navigation Bar
 */
$currentUser = currentUser();
?>
<header id="topbar">
    <div class="d-flex align-items-center gap-3">
        <button id="sidebarToggle" class="btn btn-light btn-sm border-0 shadow-none text-dark fs-5 p-2 rounded">
            <i class="bi bi-list"></i>
        </button>
        <div class="d-none d-md-block">
            <span class="text-muted small"><i class="bi bi-calendar3 me-1"></i><?= formatTanggal(date('Y-m-d'), false) ?></span>
            <span class="mx-2 text-muted">•</span>
            <span id="liveClock" class="fw-semibold text-primary small"></span>
        </div>
    </div>

    <div class="d-flex align-items-center gap-3">
        <a href="<?= BASE_URL ?>pages/registrasi.php" class="btn btn-sm btn-primary-wf d-none d-sm-inline-flex">
            <i class="bi bi-plus-lg"></i>
            <span>Input Kendaraan</span>
        </a>

        <!-- User Dropdown Menu -->
        <div class="dropdown">
            <button class="btn btn-light btn-sm dropdown-toggle d-flex align-items-center gap-2 border px-2 py-1" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 0.8rem; font-weight: bold;">
                    A
                </div>
                <div class="text-start d-none d-sm-block">
                    <span class="fw-semibold d-block text-truncate" style="max-width: 140px; font-size: 0.85rem;">
                        <?= htmlspecialchars($currentUser['nama_lengkap'] ?? 'Administrator') ?>
                    </span>
                </div>
                <span class="badge bg-danger"><i class="bi bi-shield-lock-fill me-1"></i>Admin</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-bold"><?= htmlspecialchars($currentUser['nama_lengkap'] ?? 'Administrator') ?></div>
                    <div class="text-muted small"><?= htmlspecialchars($currentUser['email'] ?? 'admin@washflow.local') ?></div>
                </li>
                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>daftar.php" target="_blank"><i class="bi bi-plus-circle me-2 text-primary"></i>Form Daftar Pelanggan</a></li>
                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>cek-status.php" target="_blank"><i class="bi bi-qr-code me-2 text-info"></i>Halaman Status Publik</a></li>
                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>pages/log_aktivitas.php"><i class="bi bi-journal-text me-2 text-primary"></i>Log Aktivitas</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item py-2 text-danger" href="<?= BASE_URL ?>logout.php" data-confirm="Apakah Anda yakin ingin keluar?">
                        <i class="bi bi-box-arrow-right me-2"></i>Keluar (Logout)
                    </a>
                </li>
            </ul>
        </div>
    </div>
</header>
