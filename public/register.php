<?php
/**
 * Register Page — MIM Laundry
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// If already logged in, redirect
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/customer/');
    exit;
}

$error = '';
$old = ['name' => '', 'email' => '', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    $old = compact('name', 'email', 'phone', 'address');
    
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        $result = registerUser($name, $email, $phone, $address, $password);
        if ($result['success']) {
            setFlash('success', 'Registrasi berhasil! Selamat datang di MIM Laundry.');
            header('Location: ' . BASE_URL . '/customer/');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'Daftar';
$isPublic = false;
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card" style="max-width: 480px;">
        <img src="<?= BASE_URL ?>/assets/img/logo.jpg" alt="MIM Laundry" class="sidebar-logo" style="margin: 0 auto;">
        <h1>Buat Akun</h1>
        <p class="auth-subtitle">Daftar untuk menikmati layanan MIM Laundry</p>

        <?php if ($error): ?>
            <div style="background: var(--error-light); color: #991b1b; padding: 10px 14px; border-radius: var(--radius-md); font-size: 0.85rem; margin-bottom: 18px; border: 1px solid rgba(239,68,68,0.2);">
                ✕ <?= sanitize($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="name">Nama Lengkap</label>
                <input type="text" id="name" name="name" class="form-control" placeholder="Masukkan nama lengkap" value="<?= sanitize($old['name']) ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="email@contoh.com" value="<?= sanitize($old['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">No. Telepon</label>
                    <input type="tel" id="phone" name="phone" class="form-control" placeholder="08xxxxxxxxxx" value="<?= sanitize($old['phone']) ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="address">Alamat</label>
                <textarea id="address" name="address" class="form-control" placeholder="Masukkan alamat lengkap" rows="2"><?= sanitize($old['address']) ?></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Min. 6 karakter" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Konfirmasi</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Ulangi password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; padding:12px; font-size:0.95rem; margin-top:8px;">
                Daftar Sekarang
            </button>
        </form>

        <div class="auth-links">
            Sudah punya akun? <a href="<?= BASE_URL ?>/public/login.php">Masuk di sini</a>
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
