<?php
/**
 * Customer — Edit Profil
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('customer');
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone'] ?? '');
        $phoneVal = ($phone === '') ? null : $phone;
        
        if ($phoneVal !== null && !preg_match('/^08[0-9]+$/', $phoneVal)) {
            setFlash('error', 'Nomor telepon harus diawali dengan 08 dan hanya terdiri dari angka.');
            header('Location: ' . BASE_URL . '/customer/profile.php');
            exit;
        }
        
        $address = trim($_POST['address'] ?? '');
        
        $db->prepare("UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?")->execute([$name, $phoneVal, $address, $user['id']]);
        $_SESSION['user_name'] = $name;
        setFlash('success', 'Profil berhasil diperbarui!');
        header('Location: ' . BASE_URL . '/customer/profile.php');
        exit;
    }
    
    if ($action === 'change_password') {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $hash = $stmt->fetchColumn();
        
        if (!password_verify($current, $hash)) {
            setFlash('error', 'Password saat ini salah.');
        } elseif ($new !== $confirm) {
            setFlash('error', 'Konfirmasi password tidak cocok.');
        } elseif (strlen($new) < 6) {
            setFlash('error', 'Password baru minimal 6 karakter.');
        } else {
            $newHash = password_hash($new, PASSWORD_DEFAULT);
            $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newHash, $user['id']]);
            setFlash('success', 'Password berhasil diubah!');
        }
        header('Location: ' . BASE_URL . '/customer/profile.php');
        exit;
    }
}

$user = getCurrentUser();

$currentPage = 'profile';
$pageTitle = 'Profil Saya';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar-customer.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Profil Saya</h1>
        <p>Kelola informasi akun dan keamanan Anda.</p>
    </div>

    <div class="content-grid">
        <!-- Profile Info -->
        <div class="glass-card">
            <div class="section-title"><h2>Informasi Pribadi</h2></div>
            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" value="<?= sanitize($user['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled>
                    <span class="form-hint">Email tidak bisa diubah.</span>
                </div>
                <div class="form-group">
                    <label>No. Telepon</label>
                    <input type="tel" name="phone" class="form-control" value="<?= sanitize($user['phone'] ?? '') ?>" placeholder="08xxxxxxxxxx">
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="address" class="form-control" rows="3" placeholder="Alamat lengkap"><?= sanitize($user['address'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="glass-card">
            <div class="section-title"><h2>Ganti Password</h2></div>
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label>Password Saat Ini</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="new_password" class="form-control" required placeholder="Min. 6 karakter">
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary">Ubah Password</button>
            </form>
        </div>
    </div>

    <!-- Account Info -->
    <div class="glass-card" style="margin-top: 24px;">
        <div class="section-title"><h2>📋 Info Akun</h2></div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
            <div style="padding: 16px; background: rgba(99,102,241,0.04); border-radius: var(--radius-md);">
                <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); font-weight: 600;">Member Sejak</div>
                <div style="font-weight: 700; margin-top: 4px;"><?= date('d M Y', strtotime($user['created_at'])) ?></div>
            </div>
            <div style="padding: 16px; background: rgba(99,102,241,0.04); border-radius: var(--radius-md);">
                <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); font-weight: 600;">Role</div>
                <div style="font-weight: 700; margin-top: 4px;">Pelanggan</div>
            </div>
            <div style="padding: 16px; background: rgba(99,102,241,0.04); border-radius: var(--radius-md);">
                <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); font-weight: 600;">Email</div>
                <div style="font-weight: 700; margin-top: 4px;"><?= sanitize($user['email']) ?></div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
