<?php
/**
 * Customer — Riwayat Pesanan
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('customer');
$db = getDB();

$statusFilter = $_GET['status'] ?? '';

$sql = "SELECT o.*, s.name as service_name, p.status as payment_status
        FROM orders o 
        JOIN services s ON o.service_id = s.id
        LEFT JOIN payments p ON o.id = p.order_id
        WHERE o.customer_id = ?";
$params = [$user['id']];

if ($statusFilter) {
    $sql .= " AND o.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY o.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$currentPage = 'history';
$pageTitle = 'Riwayat Pesanan';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar-customer.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Riwayat Pesanan</h1>
        <p>Semua pesanan laundry Anda.</p>
    </div>

    <div class="toolbar">
        <select class="filter-select" onchange="window.location.href='<?= BASE_URL ?>/customer/history.php?status='+this.value">
            <option value="">Semua Status</option>
            <?php foreach (getAllStatuses() as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= getStatusLabel($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="glass-card" style="padding: 0; overflow: hidden;">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Layanan</th>
                        <th>Berat</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Bayar</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="8"><div class="empty-state"><div class="empty-state-icon"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 12px;opacity:0.4;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg></div><h3>Belum ada riwayat pesanan</h3><p>Buat pesanan pertama Anda!</p></div></td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><span class="order-code"><?= sanitize($order['order_code']) ?></span></td>
                            <td><?= sanitize($order['service_name']) ?></td>
                            <td><?= $order['weight_kg'] ?> kg</td>
                            <td><?= formatRupiah($order['total_price']) ?></td>
                            <td><?= getStatusBadge($order['status']) ?></td>
                            <td><?= getPaymentBadge($order['payment_status'] ?? 'unpaid') ?></td>
                            <td style="font-size:0.82rem; color:var(--text-muted);"><?= date('d/m/Y', strtotime($order['created_at'])) ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/customer/track.php?code=<?= urlencode($order['order_code']) ?>" class="btn btn-outline btn-sm">Detail</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
