<?php
/**
 * Customer Dashboard — MIM Laundry
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('customer');
$db = getDB();
$stats = getCustomerStats($user['id']);

// Active orders
$activeOrders = $db->prepare("
    SELECT o.*, s.name as service_name, p.status as payment_status
    FROM orders o 
    JOIN services s ON o.service_id = s.id
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.customer_id = ? AND o.status NOT IN ('delivered')
    ORDER BY o.created_at DESC
");
$activeOrders->execute([$user['id']]);
$activeOrders = $activeOrders->fetchAll();

$currentPage = 'dashboard';
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar-customer.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Halo, <?= sanitize($user['name']) ?>!</h1>
        <p>Berikut ringkasan pesanan laundry Anda.</p>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card stat-card-primary">
            <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg></div>
            <div class="stat-value"><?= $stats['active_orders'] ?></div>
            <div class="stat-label">Pesanan Aktif</div>
        </div>
        <div class="stat-card stat-card-success">
            <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg></div>
            <div class="stat-value"><?= $stats['ready_pickup'] ?></div>
            <div class="stat-label">Siap Diambil</div>
        </div>
        <div class="stat-card stat-card-info">
            <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect></svg></div>
            <div class="stat-value"><?= $stats['total_orders'] ?></div>
            <div class="stat-label">Total Pesanan</div>
        </div>
        <div class="stat-card stat-card-accent">
            <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
            <div class="stat-value"><?= formatRupiah($stats['total_spent']) ?></div>
            <div class="stat-label">Total Pengeluaran</div>
        </div>
    </div>

    <?php if ($stats['ready_pickup'] > 0): ?>
    <div class="glass-card" style="border-left: 4px solid var(--success); margin-bottom: 24px; animation: fadeInUp 0.5s ease 0.2s both; opacity: 0;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <span style="font-size: 1.5rem; color: var(--success);"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg></span>
            <div>
                <strong style="color: var(--text-primary);">Cucian Anda Siap Diambil!</strong>
                <p style="color: var(--text-secondary); font-size: 0.88rem; margin-top: 2px;">Ada <?= $stats['ready_pickup'] ?> pesanan yang sudah siap untuk Anda ambil.</p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Active Orders -->
    <div class="glass-card" style="animation: fadeInUp 0.6s ease 0.3s both; opacity: 0;">
        <div class="section-title">
            <h2>Pesanan Aktif</h2>
            <a href="<?= BASE_URL ?>/customer/new-order.php" class="btn btn-primary btn-sm">+ Buat Pesanan</a>
        </div>

        <?php if (empty($activeOrders)): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 12px;opacity:0.4;"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg></div>
                <h3>Tidak ada pesanan aktif</h3>
                <p>Semua cucian Anda sudah selesai! Buat pesanan baru?</p>
                <a href="<?= BASE_URL ?>/customer/new-order.php" class="btn btn-primary" style="margin-top: 16px;">Buat Pesanan Baru</a>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Layanan</th>
                            <th>Berat</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Estimasi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($activeOrders as $order): ?>
                        <tr>
                            <td><span class="order-code"><?= sanitize($order['order_code']) ?></span></td>
                            <td><?= sanitize($order['service_name']) ?></td>
                            <td><?= $order['weight_kg'] ?> kg</td>
                            <td><?= formatRupiah($order['total_price']) ?></td>
                            <td><?= getStatusBadge($order['status']) ?></td>
                            <td style="font-size:0.82rem; color:var(--text-muted);"><?= $order['estimated_done'] ? date('d/m/Y H:i', strtotime($order['estimated_done'])) : '-' ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/customer/track.php?code=<?= urlencode($order['order_code']) ?>" class="btn btn-outline btn-sm">Track</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
