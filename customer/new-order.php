<?php
/**
 * Customer — Buat Pesanan Baru
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('customer');
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId = (int)$_POST['service_id'];
    $weightKg = (float)$_POST['weight_kg'];
    $notes = trim($_POST['notes'] ?? '');
    
    // Get service info
    $stmt = $db->prepare("SELECT * FROM services WHERE id = ? AND is_active = 1");
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();
    
    if (!$service) {
        setFlash('error', 'Layanan tidak valid.');
        header('Location: ' . BASE_URL . '/customer/new-order.php');
        exit;
    }
    
    if ($weightKg < 0.1 || $weightKg > 100) {
        setFlash('error', 'Berat harus di antara 0.1 kg dan 100 kg.');
        header('Location: ' . BASE_URL . '/customer/new-order.php');
        exit;
    }
    
    $totalPrice = $weightKg * $service['price_per_kg'];
    $orderCode = generateOrderCode();
    $estimatedDoneDateTime = calculateOrderEstimate($weightKg, (int)$service['estimated_days']);
    $estimatedDone = $estimatedDoneDateTime->format('Y-m-d H:i:s');
    
    $stmt = $db->prepare("INSERT INTO orders (order_code, customer_id, service_id, weight_kg, total_price, status, notes, estimated_done) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)");
    $stmt->execute([$orderCode, $user['id'], $serviceId, $weightKg, $totalPrice, $notes, $estimatedDone]);
    
    $orderId = $db->lastInsertId();
    
    // Tracking entry
    $stmt = $db->prepare("INSERT INTO order_tracking (order_id, status, note, updated_by) VALUES (?, 'pending', 'Pesanan dibuat oleh pelanggan', ?)");
    $stmt->execute([$orderId, $user['id']]);
    
    // Payment record
    $stmt = $db->prepare("INSERT INTO payments (order_id, amount, method, status) VALUES (?, ?, 'cash', 'unpaid')");
    $stmt->execute([$orderId, $totalPrice]);
    
    setFlash('success', "Pesanan berhasil dibuat! Kode pesanan Anda: {$orderCode}");
    header('Location: ' . BASE_URL . '/customer/track.php?code=' . urlencode($orderCode));
    exit;
}

// Get active services
$services = $db->query("SELECT * FROM services WHERE is_active = 1 ORDER BY price_per_kg ASC")->fetchAll();

$currentPage = 'new-order';
$pageTitle = 'Buat Pesanan';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar-customer.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Buat Pesanan Baru</h1>
        <p>Pilih layanan dan isi detail pesanan Anda.</p>
    </div>

    <div class="content-grid">
        <!-- Order Form -->
        <div class="glass-card">
            <div class="section-title"><h2>Detail Pesanan</h2></div>
            <form method="POST" id="orderForm">
                <div class="form-group">
                    <label for="service_id">Pilih Layanan</label>
                    <select name="service_id" id="service_id" class="form-control" required onchange="updateEstimate()">
                        <option value="">-- Pilih Layanan --</option>
                        <?php foreach ($services as $s): ?>
                            <option value="<?= $s['id'] ?>" 
                                    data-price="<?= $s['price_per_kg'] ?>" 
                                    data-days="<?= $s['estimated_days'] ?>"
                                    data-desc="<?= sanitize($s['description']) ?>">
                                <?= sanitize($s['name']) ?> — <?= formatRupiah($s['price_per_kg']) ?>/kg
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="serviceDesc" style="display:none; margin-bottom: 18px; padding: 12px 16px; background: rgba(99,102,241,0.04); border-radius: var(--radius-md); font-size: 0.85rem; color: var(--text-secondary); border-left: 3px solid var(--primary);"></div>

                <div class="form-group">
                    <label for="weight_kg">Estimasi Berat (kg)</label>
                    <input type="number" name="weight_kg" id="weight_kg" class="form-control" step="0.1" min="0.1" max="100" placeholder="Masukkan berat cucian" required oninput="updateEstimate()">
                    <span class="form-hint">Berat final akan ditentukan saat cucian diterima.</span>
                </div>

                <div class="form-group">
                    <label for="notes">Catatan Khusus (opsional)</label>
                    <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="Contoh: Pisahkan warna putih, ada noda di kerah baju, dll."></textarea>
                </div>

                <!-- Estimate Display -->
                <div id="estimateBox" style="display:none; padding: 20px; background: linear-gradient(135deg, rgba(99,102,241,0.06), rgba(139,92,246,0.04)); border-radius: var(--radius-md); margin-bottom: 20px; border: 1px solid rgba(99,102,241,0.1);">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 12px;">
                        <div>
                            <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); font-weight: 600;">Estimasi Biaya</div>
                            <div id="priceEstimate" style="font-size: 1.5rem; font-weight: 800; color: var(--primary); margin-top: 4px;">Rp 0</div>
                        </div>
                        <div>
                            <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); font-weight: 600;">Estimasi Selesai</div>
                            <div id="dateEstimate" style="font-size: 1.1rem; font-weight: 700; color: var(--text-primary); margin-top: 4px;">-</div>
                        </div>
                    </div>
                    <div style="border-top: 1px dashed rgba(99,102,241,0.15); padding-top: 10px; font-size: 0.76rem; color: var(--text-muted); line-height: 1.4;">
                        <strong>Catatan Beban Kerja & Kapasitas:</strong>
                        <ul style="margin: 4px 0 0 16px; padding: 0;">
                            <li>Batas maksimal input berat sekali masuk adalah 100 kg.</li>
                            <li>Toko buka pukul <strong>08:00 - 22:00</strong> setiap hari.</li>
                            <li>Estimasi di atas dihitung berdasarkan antrean mesin cuci saat ini (1 mesin berkapasitas 12 kg, durasi 90 menit per batch).</li>
                            <li style="color: var(--primary); font-weight: 600; list-style-type: '⚠ '; margin-left: 12px;">Waktu selesai mungkin tidak sepenuhnya akurat/dapat memerlukan waktu tambahan pada kondisi antrean padat.</li>
                        </ul>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;" onclick="return confirm('Konfirmasi buat pesanan?')">
                    Buat Pesanan
                </button>
            </form>
        </div>

        <!-- Service Cards -->
        <div>
            <div class="section-title" style="margin-bottom: 16px;"><h2>Layanan Tersedia</h2></div>
            <?php foreach ($services as $s): ?>
            <div class="glass-card" style="margin-bottom: 12px; padding: 18px; cursor: pointer;" onclick="selectService(<?= $s['id'] ?>)">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h3 style="font-size: 0.95rem; font-weight: 700; color: var(--text-primary);"><?= sanitize($s['name']) ?></h3>
                        <p style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 2px;"><?= sanitize($s['description']) ?></p>
                        <div style="display: flex; gap: 12px; margin-top: 6px; font-size: 0.75rem; color: var(--text-muted);">
                            <span>Estimasi: <?= $s['estimated_days'] ?> hari</span>
                        </div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 1.1rem; font-weight: 800; color: var(--primary);"><?= formatRupiah($s['price_per_kg']) ?></div>
                        <div style="font-size: 0.72rem; color: var(--text-muted);">/kg</div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<script>
/**
 * Memilih layanan laundry secara otomatis dari daftar kartu pilihan,
 * kemudian memperbarui estimasi dan memindahkan fokus ke input berat.
 */
function selectService(id) {
    document.getElementById('service_id').value = id;
    updateEstimate();
    document.getElementById('weight_kg').focus();
}

/**
 * Menghitung secara real-time estimasi total biaya dan tanggal selesai laundry
 * berdasarkan berat (kg) yang dimasukkan dan tipe layanan yang dipilih.
 */
const activeQueueBatches = <?= getActiveQueueBatches() ?>;
const washingMachinesCount = <?= (int)getSetting('washing_machines_count', '3') ?>;

function updateEstimate() {
    const serviceSelect = document.getElementById('service_id');
    const weightInput = document.getElementById('weight_kg');
    const estimateBox = document.getElementById('estimateBox');
    const priceDisplay = document.getElementById('priceEstimate');
    const dateDisplay = document.getElementById('dateEstimate');
    const descBox = document.getElementById('serviceDesc');
    
    const selected = serviceSelect.options[serviceSelect.selectedIndex];
    const price = parseFloat(selected?.dataset?.price || 0);
    const days = parseInt(selected?.dataset?.days || 0);
    const desc = selected?.dataset?.desc || '';
    const weight = parseFloat(weightInput?.value || 0);
    
    if (desc && serviceSelect.value) {
        descBox.textContent = desc;
        descBox.style.display = 'block';
    } else {
        descBox.style.display = 'none';
    }
    
    if (price > 0 && weight > 0) {
        // Batasi input berat maksimal 100 kg
        if (weight > 100) {
            weightInput.value = 100;
            updateEstimate();
            return;
        }
        
        const total = price * weight;
        priceDisplay.textContent = 'Rp ' + total.toLocaleString('id-ID');
        
        // Perhitungan berdasarkan antrean dan mesin cuci
        const machines = washingMachinesCount || 1;
        const newBatches = Math.ceil(weight / 12);
        const totalBatches = activeQueueBatches + newBatches;
        const totalMinutes = Math.ceil(totalBatches / machines) * 90;
        
        let est = new Date();
        let remainingMinutes = totalMinutes;
        
        while (remainingMinutes > 0) {
            const year = est.getFullYear();
            const month = est.getMonth();
            const date = est.getDate();
            
            const openTime = new Date(year, month, date, 8, 0, 0);
            const closeTime = new Date(year, month, date, 22, 0, 0);
            
            if (est < openTime) {
                est = new Date(openTime);
            }
            
            if (est >= closeTime) {
                est.setDate(est.getDate() + 1);
                est.setHours(8, 0, 0, 0);
                continue;
            }
            
            const diffMs = closeTime - est;
            const diffMinutes = Math.floor(diffMs / 60000);
            
            if (remainingMinutes <= diffMinutes) {
                est.setMinutes(est.getMinutes() + remainingMinutes);
                remainingMinutes = 0;
            } else {
                remainingMinutes -= diffMinutes;
                est.setDate(est.getDate() + 1);
                est.setHours(8, 0, 0, 0);
            }
        }
        
        // Estimasi dasar layanan
        const serviceEst = new Date();
        serviceEst.setDate(serviceEst.getDate() + days);
        serviceEst.setHours(22, 0, 0, 0);
        
        // Pilih estimasi terlama
        if (serviceEst > est) {
            est = serviceEst;
        }
        
        const dateStr = est.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        const timeStr = est.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        dateDisplay.textContent = dateStr + ', ' + timeStr;
        
        estimateBox.style.display = 'block';
    } else {
        estimateBox.style.display = 'none';
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
