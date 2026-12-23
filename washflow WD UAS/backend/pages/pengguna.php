<?php
/**
 * WashFlow - Manajemen Akun Pengguna & Karyawan (Admin)
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('admin');

$pageTitle = 'Kelola Akun Karyawan';
$pdo = getDBConnection();
$currentUser = currentUser();

// Tangani Tambah, Edit, & Status Pengguna (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateCsrf();
    $action = $_POST['action'];

    if ($action === 'tambah_user') {
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $username = strtolower(trim($_POST['username'] ?? ''));
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'pencuci';
        $status = $_POST['status'] ?? 'aktif';
        $telepon = cleanPhone($_POST['no_telepon'] ?? '');

        if (!empty($nama) && !empty($username) && !empty($email) && !empty($password)) {
            // Cek keunikan username dan email
            $stmtCek = $pdo->prepare("SELECT id_user FROM users WHERE username = ? OR email = ?");
            $stmtCek->execute([$username, $email]);
            if ($stmtCek->fetch()) {
                setFlash('danger', 'Username atau email sudah digunakan oleh akun lain.');
            } else {
                $hashPassword = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (nama_lengkap, username, email, password, role, status, no_telepon) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nama, $username, $email, $hashPassword, $role, $status, $telepon]);
                logAktivitas($pdo, $currentUser['id_user'], 'Tambah User', "Membuat akun {$role}: {$nama} ({$username})");
                setFlash('success', "Akun {$nama} ({$role}) berhasil dibuat!");
            }
        }
    } elseif ($action === 'edit_user') {
        $idUser = (int)($_POST['id_user'] ?? 0);
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'pencuci';
        $status = $_POST['status'] ?? 'aktif';
        $telepon = cleanPhone($_POST['no_telepon'] ?? '');

        if ($idUser > 0 && !empty($nama) && !empty($email)) {
            // Cek keunikan email
            $stmtCek = $pdo->prepare("SELECT id_user FROM users WHERE email = ? AND id_user != ?");
            $stmtCek->execute([$email, $idUser]);
            if ($stmtCek->fetch()) {
                setFlash('danger', 'Email sudah digunakan oleh akun lain.');
            } else {
                // Cegah admin menonaktifkan akun miliknya sendiri
                if ($idUser === (int)$currentUser['id_user'] && $status !== 'aktif') {
                    setFlash('danger', 'Anda tidak dapat menonaktifkan akun yang sedang aktif digunakan saat ini.');
                } else {
                    if (!empty($password)) {
                        $hashPassword = password_hash($password, PASSWORD_BCRYPT);
                        $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, email = ?, password = ?, role = ?, status = ?, no_telepon = ? WHERE id_user = ?");
                        $stmt->execute([$nama, $email, $hashPassword, $role, $status, $telepon, $idUser]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, email = ?, role = ?, status = ?, no_telepon = ? WHERE id_user = ?");
                        $stmt->execute([$nama, $email, $role, $status, $telepon, $idUser]);
                    }
                    logAktivitas($pdo, $currentUser['id_user'], 'Edit User', "Mengubah data akun ID #{$idUser} ({$nama})");
                    setFlash('success', "Data akun {$nama} berhasil diperbarui!");
                }
            }
        }
    } elseif ($action === 'toggle_status') {
        $idUser = (int)($_POST['id_user'] ?? 0);
        $statusBaru = $_POST['status_baru'] === 'aktif' ? 'aktif' : 'nonaktif';

        if ($idUser === (int)$currentUser['id_user']) {
            setFlash('danger', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        } else {
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id_user = ?");
            $stmt->execute([$statusBaru, $idUser]);
            logAktivitas($pdo, $currentUser['id_user'], 'Ubah Status User', "Mengubah status user ID #{$idUser} menjadi {$statusBaru}");
            setFlash('success', "Status akun berhasil diubah menjadi {$statusBaru}.");
        }
    }

    header('Location: ' . BASE_URL . 'pages/pengguna.php');
    exit;
}

// Ambil semua daftar akun user
$userList = $pdo->query("SELECT * FROM users ORDER BY role ASC, nama_lengkap ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div id="content-wrapper">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main id="main-content">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">Kelola Akun & Karyawan</h3>
                <p class="text-muted small mb-0">Manajemen hak akses Admin, Kasir, dan Petugas Pencuci.</p>
            </div>
            <div>
                <button type="button" class="btn btn-primary-wf" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
                    <i class="bi bi-person-plus-fill me-1"></i> Tambah Karyawan Baru
                </button>
            </div>
        </div>

        <?= renderFlashAlert() ?>

        <div class="card-wf">
            <div class="card-header">
                <h5 class="card-title">
                    <i class="bi bi-people-fill text-primary"></i> Daftar Karyawan & Pengguna (<?= count($userList) ?> orang)
                </h5>
                <div class="input-group input-group-sm" style="max-width: 250px;">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" placeholder="Cari nama / username..." data-table-search="#tableUser">
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-wf mb-0" id="tableUser">
                        <thead>
                            <tr>
                                <th>Nama Lengkap</th>
                                <th>Username / Email</th>
                                <th>Peran (Role)</th>
                                <th>Kontak WhatsApp</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($userList as $usr): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($usr['nama_lengkap']) ?></div>
                                        <div class="text-muted text-xs">ID: #<?= $usr['id_user'] ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold small">@<?= htmlspecialchars($usr['username']) ?></div>
                                        <div class="text-muted text-xs"><?= htmlspecialchars($usr['email']) ?></div>
                                    </td>
                                    <td>
                                        <?= getRoleBadge($usr['role']) ?>
                                    </td>
                                    <td>
                                        <span class="small text-muted"><?= htmlspecialchars($usr['no_telepon'] ?? '-') ?></span>
                                    </td>
                                    <td>
                                        <?php if ($usr['status'] === 'aktif'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#modalEditUser<?= $usr['id_user'] ?>" title="Edit Akun">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <?php if ($usr['id_user'] != $currentUser['id_user']): ?>
                                                <form action="pengguna.php" method="POST" class="d-inline">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="id_user" value="<?= $usr['id_user'] ?>">
                                                    <input type="hidden" name="status_baru" value="<?= $usr['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                                                    <button type="submit" class="btn btn-sm <?= $usr['status'] === 'aktif' ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= $usr['status'] === 'aktif' ? 'Nonaktifkan Akun' : 'Aktifkan Akun' ?>" data-confirm="Yakin ingin <?= $usr['status'] === 'aktif' ? 'menonaktifkan' : 'mengaktifkan' ?> akun <?= htmlspecialchars($usr['nama_lengkap']) ?>?">
                                                        <i class="bi <?= $usr['status'] === 'aktif' ? 'bi-person-slash' : 'bi-person-check' ?>"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Modal Edit Pengguna -->
                                        <div class="modal fade text-start" id="modalEditUser<?= $usr['id_user'] ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <form action="pengguna.php" method="POST">
                                                        <?= csrfField() ?>
                                                        <input type="hidden" name="action" value="edit_user">
                                                        <input type="hidden" name="id_user" value="<?= $usr['id_user'] ?>">

                                                        <div class="modal-header">
                                                            <h5 class="modal-title fw-bold">Edit Akun Karyawan</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold">Nama Lengkap *</label>
                                                                <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($usr['nama_lengkap']) ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold">Email *</label>
                                                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($usr['email']) ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold">Nomor WhatsApp / Telepon</label>
                                                                <input type="tel" name="no_telepon" class="form-control" value="<?= htmlspecialchars($usr['no_telepon'] ?? '') ?>">
                                                            </div>
                                                            <div class="row g-2 mb-3">
                                                                <div class="col-6">
                                                                    <label class="form-label small fw-semibold">Peran (Role) *</label>
                                                                    <select name="role" class="form-select" required>
                                                                        <option value="admin" <?= $usr['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                                                        <option value="kasir" <?= $usr['role'] === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                                                                        <option value="pencuci" <?= $usr['role'] === 'pencuci' ? 'selected' : '' ?>>Pencuci</option>
                                                                    </select>
                                                                </div>
                                                                <div class="col-6">
                                                                    <label class="form-label small fw-semibold">Status *</label>
                                                                    <select name="status" class="form-select" required>
                                                                        <option value="aktif" <?= $usr['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                                                        <option value="nonaktif" <?= $usr['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold">Password Baru (Opsional)</label>
                                                                <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengganti password">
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
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <!-- Modal Tambah Karyawan Baru -->
    <div class="modal fade" id="modalTambahUser" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="pengguna.php" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="tambah_user">

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-person-plus text-primary me-1"></i> Tambah Akun Karyawan
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Lengkap *</label>
                            <input type="text" name="nama_lengkap" class="form-control" placeholder="Contoh: Rahmat Hidayat" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Username *</label>
                                <input type="text" name="username" class="form-control" placeholder="Contoh: rahmat" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Peran (Role) *</label>
                                <select name="role" class="form-select" required>
                                    <option value="kasir">Kasir</option>
                                    <option value="pencuci" selected>Pencuci</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email *</label>
                            <input type="email" name="email" class="form-control" placeholder="Contoh: rahmat@washflow.local" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Kata Sandi (Password) *</label>
                            <input type="password" name="password" class="form-control" placeholder="Masukkan password kuat" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">No. WhatsApp</label>
                                <input type="tel" name="no_telepon" class="form-control" placeholder="08xxxxxxxx">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Status *</label>
                                <select name="status" class="form-select" required>
                                    <option value="aktif" selected>Aktif</option>
                                    <option value="nonaktif">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary-wf">Simpan Karyawan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
