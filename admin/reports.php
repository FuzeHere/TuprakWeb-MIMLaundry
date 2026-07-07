<?php
/**
 * Admin — Laporan
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('admin');
$db = getDB();

// Revenue calculations
$todayRevenue = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid' AND DATE(paid_at)=CURDATE()")->fetchColumn();
$weekRevenue = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
$monthRevenue = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid' AND MONTH(paid_at)=MONTH(CURDATE()) AND YEAR(paid_at)=YEAR(CURDATE())")->fetchColumn();
$totalRevenue = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'")->fetchColumn();

// Unpaid total
$unpaidTotal = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='unpaid'")->fetchColumn();

// Popular services
$popularServices = $db->query("
    SELECT s.name, COUNT(o.id) as order_count, SUM(o.total_price) as total_revenue
    FROM services s LEFT JOIN orders o ON s.id = o.service_id
    GROUP BY s.id, s.name ORDER BY order_count DESC
")->fetchAll();

// Monthly revenue for chart (last 6 months)
$monthlyData = ['labels' => [], 'values' => []];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-{$i} months"));
    $label = date('M Y', strtotime("-{$i} months"));
    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid' AND DATE_FORMAT(paid_at,'%Y-%m')=?");
    $stmt->execute([$month]);
    $monthlyData['labels'][] = $label;
    $monthlyData['values'][] = (float)$stmt->fetchColumn();
}

$currentPage = 'reports';
$pageTitle = 'Laporan';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Laporan</h1>
        <p>Ringkasan pendapatan dan statistik bisnis.</p>
    </div>

    <!-- Revenue Stats -->
    <div class="stats-grid">
        <div class="stat-card stat-card-success">
            <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
            <div class="stat-value"><?= formatRupiah($todayRevenue) ?></div>
            <div class="stat-label">Pendapatan Hari Ini</div>
        </div>
        <div class="stat-card stat-card-info">
            <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg></div>
            <div class="stat-value"><?= formatRupiah($weekRevenue) ?></div>
            <div class="stat-label">Pendapatan 7 Hari</div>
        </div>
        <div class="stat-card stat-card-primary">
            <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg></div>
            <div class="stat-value"><?= formatRupiah($monthRevenue) ?></div>
            <div class="stat-label">Pendapatan Bulan Ini</div>
        </div>
        <div class="stat-card stat-card-warning">
            <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></div>
            <div class="stat-value"><?= formatRupiah($unpaidTotal) ?></div>
            <div class="stat-label">Belum Dibayar</div>
        </div>
    </div>

    <!-- Download PDF Report Card -->
    <div class="glass-card" style="margin-bottom: 24px;">
        <div class="section-title"><h2>Unduh Laporan PDF</h2></div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
            <!-- Today Report -->
            <div style="padding: 18px; border: 1px solid var(--glass-border); border-radius: var(--radius-md); background: rgba(255,255,255,0.01); display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <h3 style="font-size: 0.95rem; font-weight: 700; color: var(--text-primary); margin-bottom: 6px;">Pendapatan Hari Ini</h3>
                    <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 16px; line-height: 1.4;">Unduh rincian seluruh transaksi laundry lunas dan tertunda yang dibuat hari ini.</p>
                </div>
                <a href="<?= BASE_URL ?>/admin/print-report.php?type=today" target="_blank" class="btn btn-primary" style="text-align:center; width: 100%; display: block; padding: 10px;">Unduh PDF Hari Ini</a>
            </div>

            <!-- Monthly Range Report -->
            <div style="padding: 18px; border: 1px solid var(--glass-border); border-radius: var(--radius-md); background: rgba(255,255,255,0.01);">
                <h3 style="font-size: 0.95rem; font-weight: 700; color: var(--text-primary); margin-bottom: 6px;">Laporan Rentang Bulanan</h3>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 12px; line-height: 1.4;">Pilih rentang bulan transaksi untuk diakumulasikan dalam laporan bulanan.</p>
                <form action="<?= BASE_URL ?>/admin/print-report.php" method="GET" target="_blank" style="display: flex; flex-direction: column; gap: 8px;">
                    <input type="hidden" name="type" value="monthly">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                        <div>
                            <label style="font-size: 0.7rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; display: block; margin-bottom: 4px;">Mulai</label>
                            <input type="month" name="start_month" class="form-control" value="<?= date('Y-m') ?>" required style="padding: 8px 10px; font-size: 0.82rem; height: auto;">
                        </div>
                        <div>
                            <label style="font-size: 0.7rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; display: block; margin-bottom: 4px;">Selesai</label>
                            <input type="month" name="end_month" class="form-control" value="<?= date('Y-m') ?>" required style="padding: 8px 10px; font-size: 0.82rem; height: auto;">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top: 8px; width: 100%; padding: 10px;">Unduh PDF Bulanan</button>
                </form>
            </div>

            <!-- Annual Range Report -->
            <div style="padding: 18px; border: 1px solid var(--glass-border); border-radius: var(--radius-md); background: rgba(255,255,255,0.01);">
                <h3 style="font-size: 0.95rem; font-weight: 700; color: var(--text-primary); margin-bottom: 6px;">Laporan Rentang Tahunan</h3>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 12px; line-height: 1.4;">Pilih rentang tahun transaksi untuk diakumulasikan dalam laporan tahunan.</p>
                <form action="<?= BASE_URL ?>/admin/print-report.php" method="GET" target="_blank" style="display: flex; flex-direction: column; gap: 8px;">
                    <input type="hidden" name="type" value="annual">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                        <div>
                            <label style="font-size: 0.7rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; display: block; margin-bottom: 4px;">Mulai</label>
                            <input type="number" name="start_year" class="form-control" value="<?= date('Y') ?>" min="2020" max="2050" required style="padding: 8px 10px; font-size: 0.82rem; height: auto;">
                        </div>
                        <div>
                            <label style="font-size: 0.7rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; display: block; margin-bottom: 4px;">Selesai</label>
                            <input type="number" name="end_year" class="form-control" value="<?= date('Y') ?>" min="2020" max="2050" required style="padding: 8px 10px; font-size: 0.82rem; height: auto;">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top: 8px; width: 100%; padding: 10px;">Unduh PDF Tahunan</button>
                </form>
            </div>
        </div>
    </div>

    <div class="content-grid">
        <!-- Monthly Chart -->
        <div class="glass-card">
            <div class="section-title"><h2>Tren Pendapatan 6 Bulan</h2></div>
            <div class="chart-container">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>

        <!-- Popular Services -->
        <div class="glass-card">
            <div class="section-title"><h2>Layanan Terpopuler</h2></div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Layanan</th>
                            <th>Pesanan</th>
                            <th>Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($popularServices as $i => $ps): ?>
                        <tr>
                            <td style="font-weight:700; color:var(--primary);"><?= $i + 1 ?></td>
                            <td style="font-weight:600;"><?= sanitize($ps['name']) ?></td>
                            <td><span class="badge badge-primary"><?= $ps['order_count'] ?></span></td>
                            <td><?= formatRupiah($ps['total_revenue'] ?? 0) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Total Revenue -->
    <div class="glass-card" style="text-align:center; padding: 40px;">
        <div style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); font-weight: 600; margin-bottom: 8px;">Total Pendapatan Keseluruhan</div>
        <div style="font-size: 2.5rem; font-weight: 800; color: var(--primary); letter-spacing: -0.03em;"><?= formatRupiah($totalRevenue) ?></div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('monthlyChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($monthlyData['labels']) ?>,
                datasets: [{
                    label: 'Pendapatan',
                    data: <?= json_encode($monthlyData['values']) ?>,
                    borderColor: '#386641',
                    backgroundColor: 'rgba(56, 102, 65, 0.08)',
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#386641',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(30, 41, 59, 0.9)',
                        padding: 12, cornerRadius: 8,
                        callbacks: { label: ctx => 'Rp ' + ctx.parsed.y.toLocaleString('id-ID') }
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 12 }, color: '#94a3b8' } },
                    y: { grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { font: { family: 'Inter', size: 12 }, color: '#94a3b8', callback: v => 'Rp ' + (v/1000) + 'k' } }
                }
            }
        });
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
