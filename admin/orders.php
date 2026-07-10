<?php
/**
 * Admin — Kelola Pesanan (Orders CRUD)
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('admin');
$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Create new order
    if ($action === 'create') {
        $customerId = (int)$_POST['customer_id'];
        $serviceId = (int)$_POST['service_id'];
        $weightKg = (float)$_POST['weight_kg'];
        $notes = trim($_POST['notes'] ?? '');
        
        $stmt = $db->prepare("SELECT * FROM services WHERE id = ?");
        $stmt->execute([$serviceId]);
        $service = $stmt->fetch();
        
        if (!$service) {
            setFlash('error', 'Layanan tidak ditemukan.');
            header('Location: ' . BASE_URL . '/admin/orders.php');
            exit;
        }
        
        if ($weightKg < 0.1 || $weightKg > 100) {
            setFlash('error', 'Berat harus di antara 0.1 kg dan 100 kg.');
            header('Location: ' . BASE_URL . '/admin/orders.php');
            exit;
        }
        
        $totalPrice = $weightKg * $service['price_per_kg'];
        $orderCode = generateOrderCode();
        $estimatedDoneDateTime = calculateOrderEstimate($weightKg, (int)$service['estimated_days']);
        $estimatedDone = $estimatedDoneDateTime->format('Y-m-d H:i:s');
        
        $stmt = $db->prepare("INSERT INTO orders (order_code, customer_id, service_id, weight_kg, total_price, status, notes, estimated_done) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)");
        $stmt->execute([$orderCode, $customerId, $serviceId, $weightKg, $totalPrice, $notes, $estimatedDone]);
        
        $orderId = $db->lastInsertId();
        
        // Create tracking entry
        $stmt = $db->prepare("INSERT INTO order_tracking (order_id, status, note, updated_by) VALUES (?, 'pending', 'Pesanan baru diterima', ?)");
        $stmt->execute([$orderId, $user['id']]);
        
        // Create payment record
        $method = $_POST['payment_method'] ?? 'cash';
        $stmt = $db->prepare("INSERT INTO payments (order_id, amount, method, status) VALUES (?, ?, ?, 'unpaid')");
        $stmt->execute([$orderId, $totalPrice, $method]);
        
        setFlash('success', "Pesanan {$orderCode} berhasil dibuat!");
        header('Location: ' . BASE_URL . '/admin/orders.php');
        exit;
    }
    
    // Update status
    if ($action === 'update_status') {
        $orderId = (int)$_POST['order_id'];
        $newStatus = $_POST['new_status'];
        $note = trim($_POST['note'] ?? '');
        
        $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $orderId]);
        
        if ($newStatus === 'delivered') {
            $db->prepare("UPDATE orders SET completed_at = NOW() WHERE id = ?")->execute([$orderId]);
        } else {
            $db->prepare("UPDATE orders SET completed_at = NULL WHERE id = ?")->execute([$orderId]);
        }
        
        $trackNote = $note ?: 'Status diperbarui ke ' . getStatusLabel($newStatus);
        $stmt = $db->prepare("INSERT INTO order_tracking (order_id, status, note, updated_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$orderId, $newStatus, $trackNote, $user['id']]);
        
        setFlash('success', 'Status pesanan berhasil diperbarui!');
        header('Location: ' . BASE_URL . '/admin/orders.php');
        exit;
    }
    
    // Update payment
    if ($action === 'update_payment') {
        $orderId = (int)$_POST['order_id'];
        $method = $_POST['payment_method'] ?? 'cash';
        $status = $_POST['payment_status'] ?? 'paid';
        
        if ($status === 'paid') {
            $stmt = $db->prepare("UPDATE payments SET method = ?, status = 'paid', paid_at = COALESCE(paid_at, NOW()) WHERE order_id = ?");
            $stmt->execute([$method, $orderId]);
        } else {
            $stmt = $db->prepare("UPDATE payments SET method = ?, status = 'unpaid', paid_at = NULL WHERE order_id = ?");
            $stmt->execute([$method, $orderId]);
        }
        
        setFlash('success', 'Informasi pembayaran berhasil diperbarui!');
        header('Location: ' . BASE_URL . '/admin/orders.php');
        exit;
    }
    
    // Delete order
    if ($action === 'delete') {
        $orderId = (int)$_POST['order_id'];
        $db->prepare("DELETE FROM orders WHERE id = ?")->execute([$orderId]);
        
        setFlash('success', 'Pesanan berhasil dihapus.');
        header('Location: ' . BASE_URL . '/admin/orders.php');
        exit;
    }
}

// Filters
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

$sql = "SELECT o.*, u.name as customer_name, s.name as service_name, p.status as payment_status, p.method as payment_method
        FROM orders o 
        JOIN users u ON o.customer_id = u.id 
        JOIN services s ON o.service_id = s.id
        LEFT JOIN payments p ON o.id = p.order_id
        WHERE 1=1";
$params = [];

if ($statusFilter) {
    $sql .= " AND o.status = ?";
    $params[] = $statusFilter;
}
if ($search) {
    $sql .= " AND (o.order_code LIKE ? OR u.name LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$sql .= " ORDER BY o.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get data for forms
$customers = $db->query("SELECT id, name, email FROM users WHERE role = 'customer' ORDER BY (email = 'anon@mimlaundry.com') DESC, name ASC")->fetchAll();
$services = $db->query("SELECT * FROM services WHERE is_active = 1 ORDER BY name")->fetchAll();

$currentPage = 'orders';
$pageTitle = 'Kelola Pesanan';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Kelola Pesanan</h1>
        <p>Buat, update, dan kelola semua pesanan laundry.</p>
    </div>

    <!-- Toolbar -->
    <div class="toolbar">
        <div class="search-box">
            <input type="text" placeholder="Cari kode pesanan atau nama pelanggan..." id="searchInput" value="<?= sanitize($search) ?>" onkeydown="if(event.key==='Enter')applyFilter()">
        </div>
        <select class="filter-select" id="statusFilter" onchange="applyFilter()">
            <option value="">Semua Status</option>
            <?php foreach (getAllStatuses() as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= getStatusLabel($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary" onclick="openModal('createModal')">
            Pesanan Baru
        </button>
    </div>

    <!-- Orders Table -->
    <div class="glass-card" style="padding: 0; overflow: hidden;">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Kode Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th>Berat</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Bayar</th>
                        <th>Metode</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="10"><div class="empty-state"><div class="empty-state-icon"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 12px;opacity:0.4;"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect></svg></div><h3>Tidak ada pesanan</h3><p>Belum ada pesanan yang sesuai filter.</p></div></td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><span class="order-code"><?= sanitize($order['order_code']) ?></span></td>
                            <td><?= sanitize($order['customer_name']) ?></td>
                            <td><?= sanitize($order['service_name']) ?></td>
                            <td><?= $order['weight_kg'] ?> kg</td>
                            <td><?= formatRupiah($order['total_price']) ?></td>
                            <td><?= getStatusBadge($order['status']) ?></td>
                            <td><?= getPaymentBadge($order['payment_status'] ?? 'unpaid') ?></td>
                            <td style="text-transform: uppercase; font-size: 0.8rem; font-weight: 600; color: var(--text-secondary);"><?= sanitize($order['payment_method'] ?? 'cash') ?></td>
                            <td style="font-size:0.82rem; color:var(--text-muted);"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($order['status'] !== 'delivered'): ?>
                                    <button class="btn btn-primary btn-sm" onclick="openStatusModal(<?= $order['id'] ?>, '<?= $order['status'] ?>', '<?= sanitize($order['order_code']) ?>')">Update</button>
                                    <?php endif; ?>
                                    <button class="btn btn-success btn-sm" onclick="openPaymentModal(<?= $order['id'] ?>, '<?= $order['payment_status'] ?? 'unpaid' ?>', '<?= $order['payment_method'] ?? 'cash' ?>', '<?= sanitize($order['order_code']) ?>')">
                                        <?= ($order['payment_status'] ?? 'unpaid') === 'paid' ? 'Edit Bayar' : 'Bayar' ?>
                                    </button>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Yakin hapus pesanan ini?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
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

<!-- Create Order Modal -->
<div class="modal-overlay" id="createModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Buat Pesanan Baru</h2>
            <button class="modal-close" onclick="closeModal('createModal')">×</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label for="customer_id">Pelanggan</label>
                    <select name="customer_id" id="customer_id" class="form-control" required>
                        <option value="">-- Pilih Pelanggan --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?> (<?= sanitize($c['email']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="service_id">Layanan</label>
                        <select name="service_id" id="service_id" class="form-control" required onchange="calcPrice()">
                            <option value="">-- Pilih Layanan --</option>
                            <?php foreach ($services as $s): ?>
                                <option value="<?= $s['id'] ?>" data-price="<?= $s['price_per_kg'] ?>" data-days="<?= $s['estimated_days'] ?>"><?= sanitize($s['name']) ?> (<?= formatRupiah($s['price_per_kg']) ?>/kg)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="weight_kg">Berat (kg)</label>
                        <input type="number" name="weight_kg" id="weight_kg" class="form-control" step="0.1" min="0.1" max="100" placeholder="0.0" required oninput="calcPrice()">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Estimasi Biaya</label>
                        <div id="priceEstimate" style="font-size: 1.3rem; font-weight: 800; color: var(--primary); padding: 8px 0;">Rp 0</div>
                    </div>
                    <div class="form-group">
                        <label for="payment_method">Metode Bayar</label>
                        <select name="payment_method" id="payment_method" class="form-control">
                            <option value="cash">Cash</option>
                            <option value="transfer">Transfer</option>
                            <option value="ewallet">E-Wallet</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="notes">Catatan</label>
                    <textarea name="notes" id="notes" class="form-control" placeholder="Catatan tambahan (opsional)" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Buat Pesanan</button>
            </div>
        </form>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal-overlay" id="statusModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Update Status Pesanan</h2>
            <button class="modal-close" onclick="closeModal('statusModal')">×</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="order_id" id="statusOrderId">
                <p style="margin-bottom:16px; font-size:0.9rem; color:var(--text-secondary);">Pesanan: <strong id="statusOrderCode"></strong></p>
                <div class="form-group">
                    <label for="new_status">Status Baru</label>
                    <select name="new_status" id="new_status" class="form-control" required>
                        <?php foreach (getAllStatuses() as $s): ?>
                            <option value="<?= $s ?>"><?= getStatusLabel($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="status_note">Catatan (opsional)</label>
                    <input type="text" name="note" id="status_note" class="form-control" placeholder="Catatan perubahan status">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('statusModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Update Status</button>
            </div>
        </form>
    </div>
</div>

<!-- Update Payment Modal -->
<div class="modal-overlay" id="paymentModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Konfirmasi & Edit Pembayaran</h2>
            <button class="modal-close" onclick="closeModal('paymentModal')">×</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="update_payment">
                <input type="hidden" name="order_id" id="paymentOrderId">
                <p style="margin-bottom:16px; font-size:0.9rem; color:var(--text-secondary);">Pesanan: <strong id="paymentOrderCode"></strong></p>
                
                <div class="form-group">
                    <label for="paymentStatusSelect">Status Pembayaran</label>
                    <select name="payment_status" id="paymentStatusSelect" class="form-control" required>
                        <option value="unpaid">Belum Bayar</option>
                        <option value="paid">Lunas</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="paymentMethodSelect">Metode Pembayaran</label>
                    <select name="payment_method" id="paymentMethodSelect" class="form-control" required>
                        <option value="cash">Cash</option>
                        <option value="transfer">Transfer</option>
                        <option value="ewallet">E-Wallet</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('paymentModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Update Pembayaran</button>
            </div>
        </form>
    </div>
</div>

<script>
/**
 * Menghitung estimasi total biaya pesanan secara real-time di panel admin
 * berdasarkan berat (kg) yang diinput dan tipe layanan yang dipilih.
 */
function calcPrice() {
    const serviceSelect = document.getElementById('service_id');
    const weightInput = document.getElementById('weight_kg');
    const priceDisplay = document.getElementById('priceEstimate');
    
    const selected = serviceSelect.options[serviceSelect.selectedIndex];
    const price = parseFloat(selected?.dataset?.price || 0);
    const weight = parseFloat(weightInput?.value || 0);
    const total = price * weight;
    
    priceDisplay.textContent = 'Rp ' + total.toLocaleString('id-ID');
}

/**
 * Membuka jendela modal untuk memperbarui status pesanan,
 * mempopulasikan ID/Kode pesanan, serta mengatur pilihan default ke status berikutnya.
 */
function openStatusModal(orderId, currentStatus, orderCode) {
    document.getElementById('statusOrderId').value = orderId;
    document.getElementById('statusOrderCode').textContent = orderCode;
    
    const select = document.getElementById('new_status');
    const statuses = <?= json_encode(getAllStatuses()) ?>;
    const currentIndex = statuses.indexOf(currentStatus);
    
    // Set status berikutnya sebagai pilihan default
    if (currentIndex < statuses.length - 1) {
        select.value = statuses[currentIndex + 1];
    }
    
    openModal('statusModal');
}

/**
 * Membuka jendela modal untuk mengedit/mengonfirmasi pembayaran pesanan,
 * mempopulasikan status pembayaran dan metode pembayaran saat ini.
 */
function openPaymentModal(orderId, currentStatus, currentMethod, orderCode) {
    document.getElementById('paymentOrderId').value = orderId;
    document.getElementById('paymentOrderCode').textContent = orderCode;
    document.getElementById('paymentStatusSelect').value = currentStatus;
    document.getElementById('paymentMethodSelect').value = currentMethod;
    openModal('paymentModal');
}

/**
 * Menerapkan pencarian nama/kode pesanan dan filter status pesanan,
 * lalu mengarahkan ulang (reload) halaman admin/orders.php dengan parameter query baru.
 */
function applyFilter() {
    const search = document.getElementById('searchInput').value;
    const status = document.getElementById('statusFilter').value;
    let url = '<?= BASE_URL ?>/admin/orders.php?';
    if (search) url += 'search=' + encodeURIComponent(search) + '&';
    if (status) url += 'status=' + encodeURIComponent(status);
    window.location.href = url;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
