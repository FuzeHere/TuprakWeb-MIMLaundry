<?php
/**
 * Helper Functions — MIM Laundry
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Menghasilkan kode pesanan unik secara otomatis: MIM-YYYYMMDD-XXX
 */
function generateOrderCode(): string {
    $db = getDB();
    $date = date('Ymd');
    $prefix = "MIM-{$date}-";
    
    $stmt = $db->prepare("SELECT order_code FROM orders WHERE order_code LIKE ? ORDER BY order_code DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    
    if ($last) {
        $lastNum = (int)substr($last, -3);
        $newNum = $lastNum + 1;
    } else {
        $newNum = 1;
    }
    
    return $prefix . str_pad($newNum, 3, '0', STR_PAD_LEFT);
}

/**
 * Memformat angka menjadi format mata uang Rupiah
 */
function formatRupiah(float $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Mendapatkan label status pesanan dalam Bahasa Indonesia
 */
function getStatusLabel(string $status): string {
    $labels = [
        'pending'   => 'Menunggu',
        'washing'   => 'Dicuci',
        'drying'    => 'Dikeringkan',
        'ironing'   => 'Disetrika',
        'ready'     => 'Siap Diambil',
        'delivered' => 'Selesai',
    ];
    return $labels[$status] ?? ucfirst($status);
}

/**
 * Mendapatkan elemen badge HTML status pesanan dengan warna yang sesuai
 */
function getStatusBadge(string $status): string {
    $colors = [
        'pending'   => 'badge-warning',
        'washing'   => 'badge-info badge-pulse',
        'drying'    => 'badge-info',
        'ironing'   => 'badge-primary',
        'ready'     => 'badge-success',
        'delivered' => 'badge-secondary',
    ];
    $class = $colors[$status] ?? 'badge-secondary';
    $label = getStatusLabel($status);
    return "<span class=\"badge {$class}\">{$label}</span>";
}

/**
 * Mendapatkan elemen badge HTML status pembayaran (Lunas / Belum Bayar)
 */
function getPaymentBadge(string $status): string {
    if ($status === 'paid') {
        return '<span class="badge badge-success">Lunas</span>';
    }
    return '<span class="badge badge-warning">Belum Bayar</span>';
}

/**
 * Mengambil riwayat lengkap pelacakan status pesanan
 */
function getStatusTimeline(int $orderId): array {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT ot.*, u.name as updated_by_name 
        FROM order_tracking ot 
        LEFT JOIN users u ON ot.updated_by = u.id 
        WHERE ot.order_id = ? 
        ORDER BY ot.created_at ASC
    ");
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}

/**
 * Membersihkan input string dari spasi berlebih dan karakter berbahaya untuk keamanan (XSS)
 */
function sanitize(?string $input): string {
    if ($input === null) {
        return '';
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Menampilkan pesan notifikasi sementara (flash message) dan langsung menghapusnya dari session
 */
function flashMessage(): string {
    if (!isset($_SESSION['flash'])) return '';
    
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    
    $type = $flash['type'] ?? 'info';
    $message = $flash['message'] ?? '';
    $iconMap = [
        'success' => '✓',
        'error'   => '✕',
        'warning' => '⚠',
        'info'    => 'ℹ',
    ];
    $icon = $iconMap[$type] ?? 'ℹ';
    
    return "<div class=\"flash-message flash-{$type}\" id=\"flashMessage\">
        <span class=\"flash-icon\">{$icon}</span>
        <span>{$message}</span>
        <button class=\"flash-close\" onclick=\"this.parentElement.remove()\">×</button>
    </div>";
}

/**
 * Menyimpan pesan notifikasi sementara (flash message) ke dalam session
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Mengambil data ringkasan statistik bisnis untuk ditampilkan di dashboard admin
 */
function getAdminStats(): array {
    $db = getDB();
    
    $stats = [];
    
    // Total orders today
    $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()");
    $stats['orders_today'] = $stmt->fetchColumn();
    
    // Total orders this month
    $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
    $stats['orders_month'] = $stmt->fetchColumn();
    
    // Revenue today
    $stmt = $db->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'paid' AND DATE(paid_at) = CURDATE()");
    $stats['revenue_today'] = $stmt->fetchColumn();
    
    // Revenue this month
    $stmt = $db->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'paid' AND MONTH(paid_at) = MONTH(CURDATE()) AND YEAR(paid_at) = YEAR(CURDATE())");
    $stats['revenue_month'] = $stmt->fetchColumn();
    
    // Total customers
    $stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'customer'");
    $stats['total_customers'] = $stmt->fetchColumn();
    
    // Orders by status
    $stmt = $db->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
    $stats['by_status'] = $stmt->fetchAll();
    
    // Pending orders count
    $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE status NOT IN ('delivered')");
    $stats['active_orders'] = $stmt->fetchColumn();
    
    // Unpaid orders
    $stmt = $db->query("SELECT COUNT(*) FROM payments WHERE status = 'unpaid'");
    $stats['unpaid_orders'] = $stmt->fetchColumn();
    
    return $stats;
}

/**
 * Mengambil data riwayat pendapatan harian selama 7 hari terakhir untuk grafik
 */
function getRevenueChart(): array {
    $db = getDB();
    $data = ['labels' => [], 'values' => []];
    
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} days"));
        $label = date('d M', strtotime("-{$i} days"));
        
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'paid' AND DATE(paid_at) = ?");
        $stmt->execute([$date]);
        
        $data['labels'][] = $label;
        $data['values'][] = (float)$stmt->fetchColumn();
    }
    
    return $data;
}

/**
 * Mengambil ringkasan statistik laundry untuk pelanggan tertentu
 */
function getCustomerStats(int $customerId): array {
    $db = getDB();
    $stats = [];
    
    // Active orders
    $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ? AND status NOT IN ('delivered')");
    $stmt->execute([$customerId]);
    $stats['active_orders'] = $stmt->fetchColumn();
    
    // Total orders
    $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ?");
    $stmt->execute([$customerId]);
    $stats['total_orders'] = $stmt->fetchColumn();
    
    // Total spent
    $stmt = $db->prepare("SELECT COALESCE(SUM(p.amount), 0) FROM payments p JOIN orders o ON p.order_id = o.id WHERE o.customer_id = ? AND p.status = 'paid'");
    $stmt->execute([$customerId]);
    $stats['total_spent'] = $stmt->fetchColumn();
    
    // Ready for pickup
    $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ? AND status = 'ready'");
    $stmt->execute([$customerId]);
    $stats['ready_pickup'] = $stmt->fetchColumn();
    
    return $stats;
}

/**
 * Mendapatkan daftar seluruh tahapan status laundry secara berurutan
 */
function getAllStatuses(): array {
    return ['pending', 'washing', 'drying', 'ironing', 'ready', 'delivered'];
}

/**
 * Mendapatkan nomor urutan (indeks 0-based) untuk tahapan status tertentu
 */
function getStatusStep(string $status): int {
    $statuses = getAllStatuses();
    $index = array_search($status, $statuses);
    return $index !== false ? $index : 0;
}

/**
 * Mendapatkan ikon representasi visual berupa kode SVG untuk setiap tahapan status
 */
function getStatusIcon(string $status): string {
    $icons = [
        'pending'   => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;display:inline-block;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>',
        'washing'   => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;display:inline-block;"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"></path></svg>',
        'drying'    => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;display:inline-block;"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>',
        'ironing'   => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;display:inline-block;"><path d="M2 10h20M2 14h20M5 6h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2z"></path></svg>',
        'ready'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;display:inline-block;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
        'delivered' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;display:inline-block;"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>',
    ];
    return $icons[$status] ?? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;display:inline-block;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>';
}

/**
 * Mendapatkan nilai pengaturan dari database
 */
function getSetting(string $key, string $default = ''): string {
    $db = getDB();
    try {
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $default;
    } catch (PDOException $e) {
        return $default;
    }
}

/**
 * Menyimpan nilai pengaturan ke database
 */
function setSetting(string $key, string $value): void {
    $db = getDB();
    try {
        $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$key, $value, $value]);
    } catch (PDOException $e) {
        // Fail silently
    }
}

/**
 * Menambahkan menit kerja ke objek DateTime dengan memperhatikan jam operasional toko (08:00 - 22:00)
 */
function addWorkingMinutes(DateTime $start, int $minutes): DateTime {
    $current = clone $start;
    
    while ($minutes > 0) {
        $year = (int)$current->format('Y');
        $month = (int)$current->format('m');
        $day = (int)$current->format('d');
        
        $openTime = new DateTime();
        $openTime->setTimezone($current->getTimezone());
        $openTime->setDate($year, $month, $day);
        $openTime->setTime(8, 0, 0);
        
        $closeTime = new DateTime();
        $closeTime->setTimezone($current->getTimezone());
        $closeTime->setDate($year, $month, $day);
        $closeTime->setTime(22, 0, 0);
        
        // Jika waktu sekarang sebelum jam operasional dimulai hari ini
        if ($current < $openTime) {
            $current = clone $openTime;
        }
        
        // Jika waktu sekarang setelah jam operasional berakhir hari ini
        if ($current >= $closeTime) {
            $current->modify('+1 day');
            $current->setTime(8, 0, 0);
            continue;
        }
        
        // Hitung sisa menit kerja hari ini
        $diffSeconds = $closeTime->getTimestamp() - $current->getTimestamp();
        $diffMinutes = (int)floor($diffSeconds / 60);
        
        if ($minutes <= $diffMinutes) {
            $current->modify("+{$minutes} minutes");
            $minutes = 0;
        } else {
            $minutes -= $diffMinutes;
            $current->modify('+1 day');
            $current->setTime(8, 0, 0);
        }
    }
    
    return $current;
}

/**
 * Menghitung total beban antrean mesin cuci saat ini (dalam jumlah batch 12kg)
 */
function getActiveQueueBatches(): int {
    $db = getDB();
    $stmt = $db->query("SELECT weight_kg FROM orders WHERE status IN ('pending', 'washing')");
    $activeWeights = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $totalBatches = 0;
    foreach ($activeWeights as $w) {
        $totalBatches += ceil($w / 12.0);
    }
    return $totalBatches;
}

/**
 * Menghitung estimasi selesai pesanan secara dinamis berdasarkan berat, durasi layanan, antrean, dan kapasitas mesin
 */
function calculateOrderEstimate(float $weightKg, int $serviceDays): DateTime {
    $machinesCount = (int)getSetting('washing_machines_count', '3');
    if ($machinesCount <= 0) {
        $machinesCount = 1;
    }
    
    // Total batch antrean saat ini + batch pesanan baru
    $queueBatches = getActiveQueueBatches();
    $newBatches = ceil($weightKg / 12.0);
    $totalBatches = $queueBatches + $newBatches;
    
    // Total menit pengerjaan cucian (1 batch = 90 menit)
    $washingMinutes = ceil($totalBatches / $machinesCount) * 90;
    
    $now = new DateTime('now');
    $machineEst = addWorkingMinutes($now, $washingMinutes);
    
    // Batas minimum sesuai durasi layanan default (dalam hari)
    $serviceEst = new DateTime('now');
    $serviceEst->modify("+{$serviceDays} days");
    $serviceEst->setTime(22, 0, 0); // Open until 10pm
    
    // Kembalikan waktu yang paling lama (paling realistis jika terjadi hambatan antrean)
    return ($machineEst > $serviceEst) ? $machineEst : $serviceEst;
}
