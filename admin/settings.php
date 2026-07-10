<?php
/**
 * Admin — Pengaturan Profil
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('admin');
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        
        $check = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$email, $user['id']]);
        if ($check->fetch()) {
            setFlash('error', 'Email sudah digunakan.');
        } else {
            $db->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?")->execute([$name, $email, $user['id']]);
            $_SESSION['user_name'] = $name;
            setFlash('success', 'Profil berhasil diperbarui!');
        }
        header('Location: ' . BASE_URL . '/admin/settings.php');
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
        header('Location: ' . BASE_URL . '/admin/settings.php');
        exit;
    }
    
    if ($action === 'update_laundry_settings') {
        $count = (int)$_POST['washing_machines_count'];
        if ($count <= 0) {
            setFlash('error', 'Jumlah mesin cuci harus minimal 1.');
        } else {
            setSetting('washing_machines_count', (string)$count);
            setFlash('success', 'Pengaturan laundry berhasil diperbarui!');
        }
        header('Location: ' . BASE_URL . '/admin/settings.php');
        exit;
    }
}

// Fetch laundry settings
$washingMachinesCount = (int)getSetting('washing_machines_count', '3');

// Refresh user data
$user = getCurrentUser();

$currentPage = 'settings';
$pageTitle = 'Pengaturan';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Pengaturan</h1>
        <p>Kelola profil dan keamanan akun Anda.</p>
    </div>

    <div class="content-grid">
        <!-- Profile -->
        <div class="glass-card">
            <div class="section-title"><h2>Edit Profil</h2></div>
            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" value="<?= sanitize($user['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="<?= sanitize($user['email']) ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </form>
        </div>

        <!-- Password -->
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

        <!-- Laundry Settings -->
        <div class="glass-card">
            <div class="section-title"><h2>Pengaturan Toko Laundry</h2></div>
            <form method="POST">
                <input type="hidden" name="action" value="update_laundry_settings">
                <div class="form-group">
                    <label>Jumlah Mesin Cuci Aktif</label>
                    <input type="number" name="washing_machines_count" class="form-control" value="<?= $washingMachinesCount ?>" min="1" required>
                    <small style="color: var(--text-muted); display: block; margin-top: 6px; font-size: 0.76rem; line-height: 1.4;">
                        Digunakan untuk menghitung estimasi waktu selesai pesanan secara dinamis.
                        Kapasitas maks per mesin adalah 12kg (durasi 90 menit per batch).
                    </small>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
            </form>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
