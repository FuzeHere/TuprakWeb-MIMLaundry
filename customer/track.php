<?php
/**
 * Customer — Track Cucian
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('customer');
$db = getDB();

$orderCode = trim($_GET['code'] ?? '');
$order = null;
$timeline = [];
$payment = null;

if ($orderCode) {
    $stmt = $db->prepare("
        SELECT o.*, s.name as service_name, s.estimated_days
        FROM orders o 
        JOIN services s ON o.service_id = s.id
        WHERE o.order_code = ? AND o.customer_id = ?
    ");
    $stmt->execute([$orderCode, $user['id']]);
    $order = $stmt->fetch();
    
    if ($order) {
        $timeline = getStatusTimeline($order['id']);
        $pStmt = $db->prepare("SELECT * FROM payments WHERE order_id = ?");
        $pStmt->execute([$order['id']]);
        $payment = $pStmt->fetch();
    }
}

$currentPage = 'track';
$pageTitle = 'Track Cucian';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar-customer.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Track Cucian</h1>
        <p>Masukkan kode pesanan untuk melihat status cucian Anda.</p>
    </div>

    <!-- Search Form -->
    <div class="glass-card" style="max-width: 600px; margin-bottom: 24px;">
        <form method="GET" style="display: flex; gap: 12px; align-items: flex-end;">
            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                <label for="code">Kode Pesanan</label>
                <input type="text" name="code" id="code" class="form-control" placeholder="Contoh: MIM-20260701-001" value="<?= sanitize($orderCode) ?>" required>
            </div>
            <button type="submit" class="btn btn-primary" style="height: 44px;">Track</button>
        </form>
    </div>

    <?php if ($orderCode && !$order): ?>
        <div class="glass-card">
            <div class="empty-state">
                <div class="empty-state-icon"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 12px;opacity:0.4;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg></div>
                <h3>Pesanan tidak ditemukan</h3>
                <p>Pastikan kode pesanan Anda benar atau pesanan tersebut milik akun Anda.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($order): ?>
        <!-- Order Info -->
        <div class="glass-card" style="margin-bottom: 24px; animation: fadeInUp 0.5s ease;">
            <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 16px; margin-bottom: 20px;">
                <div>
                    <span class="order-code" style="font-size: 1rem;"><?= sanitize($order['order_code']) ?></span>
                    <h2 style="font-size: 1.2rem; margin-top: 8px; color: var(--text-primary);"><?= sanitize($order['service_name']) ?></h2>
                </div>
                <div style="text-align: right;">
                    <?= getStatusBadge($order['status']) ?>
                    <div style="margin-top: 8px; font-size: 1.3rem; font-weight: 800; color: var(--primary);"><?= formatRupiah($order['total_price']) ?></div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; padding: 16px; background: rgba(99,102,241,0.04); border-radius: var(--radius-md);">
                <div>
                    <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); font-weight: 600;">Berat</div>
                    <div style="font-weight: 700; margin-top: 2px;"><?= $order['weight_kg'] ?> kg</div>
                </div>
                <div>
                    <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); font-weight: 600;">Tanggal Masuk</div>
                    <div style="font-weight: 700; margin-top: 2px;"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></div>
                </div>
                <div>
                    <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); font-weight: 600;">Estimasi Selesai</div>
                    <div style="font-weight: 700; margin-top: 2px;"><?= $order['estimated_done'] ? date('d M Y, H:i', strtotime($order['estimated_done'])) : '-' ?></div>
                </div>
                <div>
                    <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); font-weight: 600;">Pembayaran</div>
                    <div style="margin-top: 2px;"><?= getPaymentBadge($payment['status'] ?? 'unpaid') ?></div>
                </div>
            </div>

            <?php if ($order['notes']): ?>
                <div style="margin-top: 12px; padding: 10px 14px; background: rgba(245,158,11,0.06); border-radius: var(--radius-sm); border-left: 3px solid var(--warning);">
                    <span style="font-size: 0.82rem; color: var(--text-secondary);">Catatan: <?= sanitize($order['notes']) ?></span>
                </div>
            <?php endif; ?>

            <div style="margin-top: 16px; padding: 12px 16px; background: rgba(99,102,241,0.04); border-radius: var(--radius-sm); border: 1px solid rgba(99,102,241,0.1); font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4;">
                <span style="font-weight: 600; color: var(--primary); display: block; margin-bottom: 4px;">ℹ Informasi Estimasi Selesai:</span>
                Estimasi waktu selesai dihitung secara otomatis berdasarkan antrean mesin cuci saat ini dan kapasitas mesin (maks 12 kg, durasi 90 menit per batch). 
                Pada kondisi beban antrean padat (heavy load), pengerjaan dapat memerlukan tambahan waktu dan estimasi mungkin tidak sepenuhnya akurat.
            </div>
        </div>

        <!-- Progress Bar -->
        <div class="glass-card" style="margin-bottom: 24px; animation: fadeInUp 0.5s ease 0.1s both; opacity: 0;">
            <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: 16px;">Progress Pesanan</h3>
            <?php 
            $allStatuses = getAllStatuses();
            $currentStep = getStatusStep($order['status']);
            $progressPct = round(($currentStep / (count($allStatuses) - 1)) * 100);
            ?>
            <div class="progress-bar" style="height: 10px; margin-bottom: 12px;">
                <div class="progress-fill" style="width: <?= $progressPct ?>%;"></div>
            </div>
            <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 4px;">
                <?php foreach ($allStatuses as $i => $s): ?>
                    <div style="text-align: center; flex: 1; min-width: 60px;">
                        <div style="font-size: 1.2rem; margin-bottom: 2px; <?= $i <= $currentStep ? 'opacity:1' : 'opacity:0.3' ?>"><?= getStatusIcon($s) ?></div>
                        <div style="font-size: 0.68rem; font-weight: 600; color: <?= $i <= $currentStep ? 'var(--primary)' : 'var(--text-muted)' ?>; text-transform: uppercase; letter-spacing: 0.03em;"><?= getStatusLabel($s) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Timeline -->
        <div class="glass-card" style="animation: fadeInUp 0.5s ease 0.2s both; opacity: 0;">
            <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: 16px;">Riwayat Status</h3>
            <div class="tracking-timeline">
                <?php 
                $timelineStatuses = array_column($timeline, 'status');
                foreach ($allStatuses as $i => $s):
                    $entry = null;
                    foreach ($timeline as $t) {
                        if ($t['status'] === $s) { $entry = $t; break; }
                    }
                    $isCompleted = ($i < $currentStep || $order['status'] === 'delivered');
                    $isActive = ($s === $order['status'] && $order['status'] !== 'delivered');
                    $isPending = (!$isCompleted && !$isActive);
                    $stepClass = $isCompleted ? 'completed' : ($isActive ? 'active' : 'pending');
                ?>
                <div class="timeline-step <?= $stepClass ?>">
                    <div class="timeline-dot"><?= getStatusIcon($s) ?></div>
                    <div class="timeline-content">
                        <div class="timeline-title"><?= getStatusLabel($s) ?></div>
                        <?php if ($entry): ?>
                            <div class="timeline-time"><?= date('d M Y, H:i', strtotime($entry['created_at'])) ?></div>
                            <?php if ($entry['note']): ?>
                                <div class="timeline-note"><?= sanitize($entry['note']) ?></div>
                            <?php endif; ?>
                        <?php elseif (!$isPending): ?>
                            <div class="timeline-time">Menunggu...</div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
