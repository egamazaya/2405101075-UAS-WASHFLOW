<?php
/**
 * WashFlow - Halaman Login Administrator & Kasir
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$allowedRoles = ['admin', 'kasir'];

$redirectByRole = static function (string $role): string {
    return $role === 'admin'
        ? BASE_URL . 'pages/dashboard.php'
        : BASE_URL . 'pages/transaksi.php';
};

// Jika sudah login, arahkan sesuai role (cegah loop dengan dashboard kasir)
if (isLoggedIn()) {
    $currentRole = strtolower(trim($_SESSION['user']['role'] ?? ''));
    if (in_array($currentRole, $allowedRoles, true)) {
        header('Location: ' . $redirectByRole($currentRole));
        exit;
    }
    unset($_SESSION['user']);
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrf();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) LIMIT 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $role = strtolower(trim($user['role'] ?? ''));

            if (!in_array($role, $allowedRoles, true)) {
                $error = 'Akses Ditolak: Halaman login ini hanya untuk Administrator dan Kasir.';
            } elseif (($user['status'] ?? '') !== 'aktif') {
                $error = 'Akun ini berstatus nonaktif. Silakan hubungi pengelola sistem.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id_user'      => $user['id_user'],
                    'nama_lengkap' => $user['nama_lengkap'],
                    'username'     => $user['username'],
                    'email'        => $user['email'],
                    'role'         => $role,
                    'no_telepon'   => $user['no_telepon']
                ];

                $roleLabel = $role === 'admin' ? 'Admin' : 'Kasir';
                logAktivitas(
                    $pdo,
                    $user['id_user'],
                    "Login {$roleLabel}",
                    "{$roleLabel} {$user['nama_lengkap']} berhasil login ke sistem."
                );
                setFlash('success', "Selamat datang kembali, {$user['nama_lengkap']} ({$roleLabel})!");

                header('Location: ' . $redirectByRole($role));
                exit;
            }
        } else {
            $error = 'Username atau kata sandi tidak cocok. Silakan periksa kembali.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Petugas — WashFlow</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🚿</text></svg>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0a192f 0%, #0f2b48 50%, #1a3c61 100%);
            padding: 20px;
        }
        .login-card {
            max-width: 440px;
            width: 100%;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #0f2b48 0%, #1e3a5f 100%);
            padding: 2.2rem 2rem;
            color: #ffffff;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <div class="d-inline-flex align-items-center justify-content-center bg-white bg-opacity-10 rounded-circle p-3 mb-2">
            <i class="bi bi-shield-lock-fill text-info fs-1"></i>
        </div>
        <h3 class="fw-bold mb-1">Wash<span class="text-info">Flow</span></h3>
        <p class="text-white text-opacity-75 small mb-0">Portal Login Administrator &amp; Kasir</p>
    </div>

    <div class="p-4 p-sm-4">
        <?= renderFlashAlert() ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger d-flex align-items-center py-2 px-3 small mb-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div><?= htmlspecialchars($error) ?></div>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" autocomplete="off">
            <?= csrfField() ?>

            <div class="mb-3">
                <label for="username" class="form-label fw-semibold small text-muted">Username / Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person-fill"></i></span>
                    <input type="text" class="form-control border-start-0" id="username" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="Masukkan username admin atau kasir" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label for="password" class="form-label fw-semibold small text-muted">Kata Sandi</label>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small text-muted" id="togglePasswordBtn">
                        <i class="bi bi-eye" id="togglePasswordIcon"></i> Tampilkan
                    </button>
                </div>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="Masukkan kata sandi" required>
                </div>
            </div>

            <div class="d-grid gap-2 mt-4">
                <button type="submit" class="btn btn-accent-wf py-2 fs-6 fw-bold">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                </button>
            </div>
        </form>

        <div class="mt-4 pt-3 border-top text-center">
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-danger btn-sm flex-fill py-2" onclick="fillDemo('admin', 'admin123')">
                    <i class="bi bi-key-fill me-1"></i> Isi Admin
                </button>
                <button type="button" class="btn btn-outline-primary btn-sm flex-fill py-2" onclick="fillDemo('kasir', 'kasir123')">
                    <i class="bi bi-cash-stack me-1"></i> Isi Kasir
                </button>
            </div>
        </div>

        <div class="card bg-light border-0 mt-3 p-3 text-center">
            <div class="small fw-bold text-dark mb-1">Bukan Petugas / Administrator?</div>
            <p class="text-muted small mb-2">Pelanggan tidak perlu login! Cukup daftarkan kendaraan atau cek status pengerjaan.</p>
            <div class="d-flex gap-2 justify-content-center">
                <a href="daftar.php" class="btn btn-sm btn-primary flex-fill">
                    <i class="bi bi-plus-circle me-1"></i> Daftar Cuci
                </a>
                <a href="cek-status.php" class="btn btn-sm btn-outline-secondary flex-fill">
                    <i class="bi bi-search me-1"></i> Cek Status
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function fillDemo(username, password) {
    document.getElementById('username').value = username;
    document.getElementById('password').value = password;
}

const toggleBtn = document.getElementById('togglePasswordBtn');
const passwordInput = document.getElementById('password');
const toggleIcon = document.getElementById('togglePasswordIcon');

if (toggleBtn && passwordInput) {
    toggleBtn.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        toggleIcon.classList.toggle('bi-eye');
        toggleIcon.classList.toggle('bi-eye-slash');
    });
}
</script>
</body>
</html>