<?php
/**
 * Admin — Kelola Layanan
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('admin');
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $stmt = $db->prepare("INSERT INTO services (name, price_per_kg, estimated_days, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([trim($_POST['name']), (float)$_POST['price_per_kg'], (int)$_POST['estimated_days'], trim($_POST['description'] ?? '')]);
        setFlash('success', 'Layanan berhasil ditambahkan!');
        header('Location: ' . BASE_URL . '/admin/services.php');
        exit;
    }
    
    if ($action === 'edit') {
        $stmt = $db->prepare("UPDATE services SET name = ?, price_per_kg = ?, estimated_days = ?, description = ? WHERE id = ?");
        $stmt->execute([trim($_POST['name']), (float)$_POST['price_per_kg'], (int)$_POST['estimated_days'], trim($_POST['description'] ?? ''), (int)$_POST['service_id']]);
        setFlash('success', 'Layanan berhasil diperbarui!');
        header('Location: ' . BASE_URL . '/admin/services.php');
        exit;
    }
    
    if ($action === 'toggle') {
        $id = (int)$_POST['service_id'];
        $db->prepare("UPDATE services SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
        setFlash('success', 'Status layanan diperbarui.');
        header('Location: ' . BASE_URL . '/admin/services.php');
        exit;
    }
    
    if ($action === 'delete') {
        $id = (int)$_POST['service_id'];
        $check = $db->prepare("SELECT COUNT(*) FROM orders WHERE service_id = ?");
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            setFlash('error', 'Tidak bisa menghapus layanan yang memiliki pesanan. Nonaktifkan saja.');
        } else {
            $db->prepare("DELETE FROM services WHERE id = ?")->execute([$id]);
            setFlash('success', 'Layanan berhasil dihapus.');
        }
        header('Location: ' . BASE_URL . '/admin/services.php');
        exit;
    }
}

$servicesList = $db->query("SELECT s.*, (SELECT COUNT(*) FROM orders WHERE service_id = s.id) as usage_count FROM services s ORDER BY s.created_at")->fetchAll();

$currentPage = 'services';
$pageTitle = 'Kelola Layanan';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Kelola Layanan</h1>
        <p>Atur jenis layanan dan harga laundry.</p>
    </div>

    <div class="toolbar">
        <div style="flex:1;"></div>
        <button class="btn btn-primary" onclick="openModal('createModal')">Tambah Layanan</button>
    </div>

    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
        <?php foreach ($servicesList as $s): ?>
        <div class="glass-card" style="position: relative; opacity: <?= $s['is_active'] ? '1' : '0.6' ?>;">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary);"><?= sanitize($s['name']) ?></h3>
                    <span class="badge <?= $s['is_active'] ? 'badge-success' : 'badge-secondary' ?>" style="margin-top: 4px;">
                        <?= $s['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                    </span>
                </div>
                <div style="font-size: 1.3rem; font-weight: 800; color: var(--primary);"><?= formatRupiah($s['price_per_kg']) ?><span style="font-size:0.72rem; color:var(--text-muted); font-weight:500;">/kg</span></div>
            </div>
            <p style="font-size: 0.84rem; color: var(--text-secondary); margin-bottom: 12px; line-height: 1.5;"><?= sanitize($s['description'] ?: 'Tidak ada deskripsi') ?></p>
            <div style="display: flex; gap: 16px; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 16px;">
                <span>Estimasi: <?= $s['estimated_days'] ?> hari</span>
                <span>Pesanan: <?= $s['usage_count'] ?></span>
            </div>
            <div class="btn-group">
                <button class="btn btn-outline btn-sm" onclick="openEditService(<?= htmlspecialchars(json_encode($s)) ?>)">Edit</button>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="service_id" value="<?= $s['id'] ?>">
                    <button type="submit" class="btn btn-sm <?= $s['is_active'] ? 'btn-outline' : 'btn-success' ?>">
                        <?= $s['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                    </button>
                </form>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Yakin hapus layanan ini?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="service_id" value="<?= $s['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</main>

<!-- Create Service Modal -->
<div class="modal-overlay" id="createModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Tambah Layanan</h2>
            <button class="modal-close" onclick="closeModal('createModal')">×</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label>Nama Layanan</label>
                    <input type="text" name="name" class="form-control" required placeholder="Contoh: Cuci Biasa">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Harga per Kg (Rp)</label>
                        <input type="number" name="price_per_kg" class="form-control" required min="0" step="500" placeholder="10000">
                    </div>
                    <div class="form-group">
                        <label>Estimasi (hari)</label>
                        <input type="number" name="estimated_days" class="form-control" required min="1" value="3">
                    </div>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Deskripsi singkat layanan..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Tambah</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Service Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Edit Layanan</h2>
            <button class="modal-close" onclick="closeModal('editModal')">×</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="service_id" id="editSvcId">
                <div class="form-group">
                    <label>Nama Layanan</label>
                    <input type="text" name="name" id="editSvcName" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Harga per Kg (Rp)</label>
                        <input type="number" name="price_per_kg" id="editSvcPrice" class="form-control" required min="0" step="500">
                    </div>
                    <div class="form-group">
                        <label>Estimasi (hari)</label>
                        <input type="number" name="estimated_days" id="editSvcDays" class="form-control" required min="1">
                    </div>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" id="editSvcDesc" class="form-control" rows="3"></textarea>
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
 * Membuka jendela modal untuk mengedit data layanan laundry,
 * serta mempopulasikan form input dengan rincian detail layanan yang dipilih.
 */
function openEditService(s) {
    document.getElementById('editSvcId').value = s.id;
    document.getElementById('editSvcName').value = s.name;
    document.getElementById('editSvcPrice').value = s.price_per_kg;
    document.getElementById('editSvcDays').value = s.estimated_days;
    document.getElementById('editSvcDesc').value = s.description || '';
    openModal('editModal');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
