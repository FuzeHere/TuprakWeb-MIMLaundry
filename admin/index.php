<?php
/**
 * Admin Dashboard — MIM Laundry
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('admin');
$stats = getAdminStats();
$chartData = getRevenueChart();

// Recent orders
$db = getDB();
$recentOrders = $db->query("
    SELECT o.*, u.name as customer_name, s.name as service_name, p.status as payment_status
    FROM orders o 
    JOIN users u ON o.customer_id = u.id 
    JOIN services s ON o.service_id = s.id
    LEFT JOIN payments p ON o.id = p.order_id
    ORDER BY o.created_at DESC LIMIT 5
")->fetchAll();

$currentPage = 'dashboard';
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Dashboard</h1>
        <p>Selamat datang, <?= sanitize($user['name']) ?>! Berikut ringkasan bisnis Anda.</p>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card stat-card-primary">
            <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect></svg></div>
            <div class="stat-value"><?= $stats['orders_today'] ?></div>
            <div class="stat-label">Pesanan Hari Ini</div>
        </div>
        <div class="stat-card stat-card-success">
            <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
            <div class="stat-value"><?= formatRupiah($stats['revenue_month']) ?></div>
            <div class="stat-label">Pendapatan Bulan Ini</div>
        </div>
        <div class="stat-card stat-card-info">
            <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg></div>
            <div class="stat-value"><?= $stats['active_orders'] ?></div>
            <div class="stat-label">Pesanan Aktif</div>
        </div>
        <div class="stat-card stat-card-warning">
            <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg></div>
            <div class="stat-value"><?= $stats['total_customers'] ?></div>
            <div class="stat-label">Total Pelanggan</div>
        </div>
    </div>

    <div class="content-grid">
        <!-- Revenue Chart -->
        <div class="glass-card">
            <div class="section-title">
                <h2>Pendapatan 7 Hari Terakhir</h2>
            </div>
            <div class="chart-container">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>

        <!-- Status Overview -->
        <div class="glass-card">
            <div class="section-title">
                <h2>Status Pesanan</h2>
            </div>
            <div style="padding: 10px 0;">
                <?php
                $statusMap = ['pending' => 0, 'washing' => 0, 'drying' => 0, 'ironing' => 0, 'ready' => 0, 'delivered' => 0];
                foreach ($stats['by_status'] as $s) {
                    $statusMap[$s['status']] = $s['count'];
                }
                $totalOrders = array_sum($statusMap) ?: 1;
                foreach ($statusMap as $status => $count):
                    $pct = round(($count / $totalOrders) * 100);
                ?>
                <div style="margin-bottom: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                        <span style="font-size: 0.84rem; font-weight: 500; color: var(--text-secondary);">
                            <?= getStatusIcon($status) ?> <?= getStatusLabel($status) ?>
                        </span>
                        <span style="font-size: 0.82rem; font-weight: 700; color: var(--text-primary);"><?= $count ?></span>
                    </div>
                    <div class="progress-bar" style="margin: 0;">
                        <div class="progress-fill" style="width: <?= $pct ?>%;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="glass-card" style="animation: fadeInUp 0.6s ease 0.3s both; opacity: 0;">
        <div class="section-title">
            <h2>Pesanan Terbaru</h2>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline btn-sm">Lihat Semua →</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th>Berat</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Pembayaran</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="7" class="empty-state" style="padding: 30px;"><p>Belum ada pesanan.</p></td></tr>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td><span class="order-code"><?= sanitize($order['order_code']) ?></span></td>
                            <td><?= sanitize($order['customer_name']) ?></td>
                            <td><?= sanitize($order['service_name']) ?></td>
                            <td><?= $order['weight_kg'] ?> kg</td>
                            <td><?= formatRupiah($order['total_price']) ?></td>
                            <td><?= getStatusBadge($order['status']) ?></td>
                            <td><?= getPaymentBadge($order['payment_status'] ?? 'unpaid') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('revenueChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chartData['labels']) ?>,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: <?= json_encode($chartData['values']) ?>,
                    backgroundColor: 'rgba(99, 102, 241, 0.15)',
                    borderColor: '#6366f1',
                    borderWidth: 2,
                    borderRadius: 8,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(30, 41, 59, 0.9)',
                        titleFont: { family: 'Inter' },
                        bodyFont: { family: 'Inter' },
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Inter', size: 12 }, color: '#94a3b8' }
                    },
                    y: {
                        grid: { color: 'rgba(0,0,0,0.04)' },
                        ticks: {
                            font: { family: 'Inter', size: 12 },
                            color: '#94a3b8',
                            callback: function(value) { return 'Rp ' + (value/1000) + 'k'; }
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
