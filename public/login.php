<?php
/**
 * Login Page — MIM Laundry
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Handle logout
if (isset($_GET['logout'])) {
    logoutUser();
}

// If already logged in, redirect
if (isLoggedIn()) {
    $user = getCurrentUser();
    if ($user['role'] === 'admin') {
        header('Location: ' . BASE_URL . '/admin/');
    } else {
        header('Location: ' . BASE_URL . '/customer/');
    }
    exit;
}

// Handle login form submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Email dan password wajib diisi.';
    } else {
        $result = loginUser($email, $password);
        if ($result['success']) {
            setFlash('success', 'Selamat datang kembali!');
            if ($result['role'] === 'admin') {
                header('Location: ' . BASE_URL . '/admin/');
            } else {
                header('Location: ' . BASE_URL . '/customer/');
            }
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'Login';
$isPublic = false;
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <img src="<?= BASE_URL ?>/assets/img/logo.jpg" alt="MIM Laundry" class="sidebar-logo" style="margin: 0 auto;">
        <h1>Selamat Datang</h1>
        <p class="auth-subtitle">Masuk ke akun MIM Laundry Anda</p>

        <?php if ($error): ?>
            <div style="background: var(--error-light); color: #991b1b; padding: 10px 14px; border-radius: var(--radius-md); font-size: 0.85rem; margin-bottom: 18px; border: 1px solid rgba(239,68,68,0.2);">
                ✕ <?= sanitize($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="Masukkan email Anda" value="<?= sanitize($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; padding:12px; font-size:0.95rem; margin-top:8px;">
                Masuk
            </button>
        </form>

        <div class="auth-links">
            Belum punya akun? <a href="<?= BASE_URL ?>/public/register.php">Daftar Sekarang</a>
        </div>
        <div class="auth-links" style="margin-top: 10px;">
            <a href="<?= BASE_URL ?>/public/">← Kembali ke Beranda</a>
        </div>
    </div>
</div>

<?php
$isPublic = false;
include __DIR__ . '/../includes/footer.php';
?>
