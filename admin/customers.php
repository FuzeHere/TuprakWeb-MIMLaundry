<?php
/**
 * Admin — Kelola Pelanggan
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('admin');
$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone'] ?? '');
        $phoneVal = ($phone === '') ? null : $phone;
        
        if ($phoneVal !== null && !preg_match('/^08[0-9]+$/', $phoneVal)) {
            setFlash('error', 'Nomor telepon harus diawali dengan 08 dan hanya terdiri dari angka.');
            header('Location: ' . BASE_URL . '/admin/customers.php');
            exit;
        }
        
        $password = password_hash('password123', PASSWORD_DEFAULT);
        
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            setFlash('error', 'Email sudah terdaftar.');
        } else {
            $stmt = $db->prepare("INSERT INTO users (name, email, phone, address, password, role) VALUES (?, ?, ?, ?, ?, 'customer')");
            $stmt->execute([$name, $email, $phoneVal, $address, $password]);
            setFlash('success', 'Pelanggan berhasil ditambahkan! (Password default: password123)');
        }
        header('Location: ' . BASE_URL . '/admin/customers.php');
        exit;
    }
    
    if ($action === 'edit') {
        $id = (int)$_POST['customer_id'];
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone'] ?? '');
        $phoneVal = ($phone === '') ? null : $phone;
        
        if ($phoneVal !== null && !preg_match('/^08[0-9]+$/', $phoneVal)) {
            setFlash('error', 'Nomor telepon harus diawali dengan 08 dan hanya terdiri dari angka.');
            header('Location: ' . BASE_URL . '/admin/customers.php');
            exit;
        }
        
        $address = trim($_POST['address'] ?? '');
        
        // Check if email already used by another user
        $check = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$email, $id]);
        if ($check->fetch()) {
            setFlash('error', 'Email sudah digunakan oleh pelanggan lain.');
        } else {
            $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ? AND role = 'customer'");
            $stmt->execute([$name, $email, $phoneVal, $address, $id]);
            setFlash('success', 'Data pelanggan berhasil diperbarui.');
        }
        header('Location: ' . BASE_URL . '/admin/customers.php');
        exit;
    }
    
    if ($action === 'delete') {
        $id = (int)$_POST['customer_id'];
        $db->prepare("DELETE FROM users WHERE id = ? AND role = 'customer'")->execute([$id]);
        setFlash('success', 'Pelanggan berhasil dihapus.');
        header('Location: ' . BASE_URL . '/admin/customers.php');
        exit;
    }
}

// Search
$search = trim($_GET['search'] ?? '');
$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM orders WHERE customer_id = u.id) as total_orders,
        (SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN orders o ON p.order_id = o.id WHERE o.customer_id = u.id AND p.status = 'paid') as total_spent
        FROM users u WHERE u.role = 'customer'";
$params = [];

if ($search) {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $params = ["%{$search}%", "%{$search}%", "%{$search}%"];
}
$sql .= " ORDER BY u.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$customersList = $stmt->fetchAll();

$currentPage = 'customers';
$pageTitle = 'Kelola Pelanggan';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Kelola Pelanggan</h1>
        <p>Data pelanggan MIM Laundry.</p>
    </div>

    <div class="toolbar">
        <div class="search-box">
            <input type="text" placeholder="Cari pelanggan..." id="searchInput" value="<?= sanitize($search) ?>" onkeydown="if(event.key==='Enter'){window.location.href='<?= BASE_URL ?>/admin/customers.php?search='+encodeURIComponent(this.value)}">
        </div>
        <button class="btn btn-primary" onclick="openModal('createModal')">Tambah Pelanggan</button>
    </div>

    <div class="glass-card" style="padding: 0; overflow: hidden;">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Total Pesanan</th>
                        <th>Total Bayar</th>
                        <th>Bergabung</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customersList)): ?>
                        <tr><td colspan="7"><div class="empty-state"><div class="empty-state-icon"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 12px;opacity:0.4;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg></div><h3>Belum ada pelanggan</h3></div></td></tr>
                    <?php else: ?>
                        <?php foreach ($customersList as $c): ?>
                        <tr>
                            <td style="font-weight:600;"><?= sanitize($c['name']) ?></td>
                            <td><?= sanitize($c['email']) ?></td>
                            <td><?= sanitize($c['phone'] ?: '-') ?></td>
                            <td><span class="badge badge-primary"><?= $c['total_orders'] ?> pesanan</span></td>
                            <td><?= formatRupiah($c['total_spent']) ?></td>
                            <td style="font-size:0.82rem; color:var(--text-muted);"><?= date('d/m/Y', strtotime($c['created_at'])) ?></td>
                            <td>
                                <div class="table-actions">
                                    <button class="btn btn-outline btn-sm" onclick="openEditModal(<?= htmlspecialchars(json_encode($c)) ?>)">Edit</button>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Yakin hapus pelanggan ini? Semua pesanannya juga akan terhapus.')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="customer_id" value="<?= $c['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Create Customer Modal -->
<div class="modal-overlay" id="createModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Tambah Pelanggan</h2>
            <button class="modal-close" onclick="closeModal('createModal')">×</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" required placeholder="Nama pelanggan">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required placeholder="email@contoh.com">
                    </div>
                    <div class="form-group">
                        <label>Telepon</label>
                        <input type="tel" name="phone" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Alamat lengkap"></textarea>
                </div>
                <p class="form-hint">Password default: <strong>password123</strong></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Tambah</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Customer Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Edit Pelanggan</h2>
            <button class="modal-close" onclick="closeModal('editModal')">×</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="customer_id" id="editId">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="name" id="editName" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="editEmail" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Telepon</label>
                        <input type="tel" name="phone" id="editPhone" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="address" id="editAddress" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
/**
 * Membuka jendela modal untuk mengedit data profil pelanggan,
 * serta mempopulasikan form input dengan data detail pelanggan yang dipilih.
 */
function openEditModal(customer) {
    document.getElementById('editId').value = customer.id;
    document.getElementById('editName').value = customer.name;
    document.getElementById('editEmail').value = customer.email;
    document.getElementById('editPhone').value = customer.phone || '';
    document.getElementById('editAddress').value = customer.address || '';
    openModal('editModal');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
