<?php
/**
 * Admin — Cetak Laporan Pendapatan Detail
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('admin');
$db = getDB();

$type = $_GET['type'] ?? 'today';
$title = '';
$data = [];
$summary = [
    'total_orders' => 0,
    'total_weight' => 0.0,
    'total_revenue' => 0.0,
    'total_unpaid' => 0.0,
];

$whereClause = "";
$params = [];

if ($type === 'today') {
    $title = 'Laporan Detail Pendapatan Hari Ini (' . date('d/m/Y') . ')';
    $whereClause = "WHERE DATE(o.created_at) = CURDATE()";
} elseif ($type === 'monthly') {
    $start = $_GET['start_month'] ?? date('Y-m');
    $end = $_GET['end_month'] ?? date('Y-m');
    $title = 'Laporan Detail Pendapatan Bulanan (Rentang: ' . date('m/Y', strtotime($start)) . ' s/d ' . date('m/Y', strtotime($end)) . ')';
    $whereClause = "WHERE DATE_FORMAT(o.created_at, '%Y-%m') BETWEEN ? AND ?";
    $params = [$start, $end];
} elseif ($type === 'annual') {
    $start = $_GET['start_year'] ?? date('Y');
    $end = $_GET['end_year'] ?? date('Y');
    $title = 'Laporan Detail Pendapatan Tahunan (Rentang: ' . $start . ' - ' . $end . ')';
    $whereClause = "WHERE DATE_FORMAT(o.created_at, '%Y') BETWEEN ? AND ?";
    $params = [$start, $end];
}

// Query to get detailed orders listing
$stmt = $db->prepare("
    SELECT o.order_code, u.name as customer_name, s.name as service_name, o.weight_kg, o.total_price, p.status as payment_status, p.method as payment_method, o.created_at
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    JOIN services s ON o.service_id = s.id
    LEFT JOIN payments p ON o.id = p.order_id
    $whereClause
    ORDER BY o.created_at ASC
");
$stmt->execute($params);
$data = $stmt->fetchAll();

// Calculate aggregates
foreach ($data as $r) {
    $summary['total_orders']++;
    $summary['total_weight'] += (float)$r['weight_kg'];
    if ($r['payment_status'] === 'paid') {
        $summary['total_revenue'] += (float)$r['total_price'];
    } else {
        $summary['total_unpaid'] += (float)$r['total_price'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            color: #1e293b;
            background: #fff;
            margin: 0;
            padding: 30px;
            font-size: 12px;
            line-height: 1.5;
        }
        .header {
            border-bottom: 2px solid #386641;
            padding-bottom: 20px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header-logo-title {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .logo {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
        }
        .company-name {
            font-size: 20px;
            font-weight: 800;
            color: #386641;
            margin: 0;
        }
        .company-details {
            font-size: 11px;
            color: #64748b;
            margin: 4px 0 0;
        }
        .report-meta {
            text-align: right;
            font-size: 11px;
            color: #64748b;
        }
        .report-title {
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
            margin: 0 0 20px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .summary-boxes {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 30px;
        }
        .summary-box {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 14px;
            background: #f8fafc;
        }
        .summary-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .summary-val {
            font-size: 16px;
            font-weight: 700;
            color: #386641;
            margin-top: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 40px;
        }
        th, td {
            text-align: left;
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background: #f1f5f9;
            font-weight: 600;
            color: #475569;
            font-size: 11px;
            text-transform: uppercase;
        }
        .text-right {
            text-align: right;
        }
        .footer-sign {
            margin-top: 60px;
            display: flex;
            justify-content: flex-end;
            page-break-inside: avoid;
        }
        .sign-area {
            text-align: center;
            width: 200px;
        }
        .sign-title {
            font-size: 11px;
            color: #64748b;
            margin-bottom: 60px;
        }
        .sign-name {
            font-weight: 700;
            border-bottom: 1px solid #1e293b;
            padding-bottom: 4px;
        }
        .no-print-bar {
            background: #f1f5f9;
            padding: 12px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #cbd5e1;
            margin: -30px -30px 30px -30px;
        }
        .btn {
            background: #386641;
            color: #fff;
            border: none;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-outline {
            background: transparent;
            color: #64748b;
            border: 1px solid #cbd5e1;
        }
        @media print {
            .no-print-bar {
                display: none;
            }
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <span style="font-weight:600; color:#475569;">Laporan Siap Dicetak</span>
        <div style="display:flex; gap:10px;">
            <button class="btn btn-outline" onclick="window.close()">Tutup</button>
            <button class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="header">
        <div class="header-logo-title">
            <img src="<?= BASE_URL ?>/assets/img/logo.jpg" alt="Logo" class="logo">
            <div>
                <h1 class="company-name">MIM Laundry</h1>
                <p class="company-details">Jl. Laundry No. 1, Makassar, Indonesia | Telp: 081234567890</p>
            </div>
        </div>
        <div class="report-meta">
            <div>Tanggal Cetak: <?= date('d/m/Y H:i') ?></div>
            <div>Dicetak Oleh: <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </div>

    <div class="report-title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></div>

    <div class="summary-boxes">
        <div class="summary-box">
            <div class="summary-label">Total Pesanan</div>
            <div class="summary-val"><?= $summary['total_orders'] ?></div>
        </div>
        <div class="summary-box">
            <div class="summary-label">Total Berat</div>
            <div class="summary-val"><?= number_format($summary['total_weight'], 1) ?> kg</div>
        </div>
        <div class="summary-box">
            <div class="summary-label">Pendapatan (Lunas)</div>
            <div class="summary-val"><?= formatRupiah($summary['total_revenue']) ?></div>
        </div>
        <div class="summary-box">
            <div class="summary-label">Belum Dibayar</div>
            <div class="summary-val" style="color:#ef4444;"><?= formatRupiah($summary['total_unpaid']) ?></div>
        </div>
    </div>

    <?php if (empty($data)): ?>
        <p style="text-align:center; padding:40px; color:#64748b; border:1px dashed #cbd5e1; border-radius:6px;">Tidak ada transaksi pada periode ini.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th style="width: 30px;">No</th>
                    <th>Tanggal</th>
                    <th>Kode Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Layanan</th>
                    <th>Berat</th>
                    <th>Total Biaya</th>
                    <th>Status Bayar</th>
                    <th>Metode</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $index => $r): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                        <td style="font-weight:600; font-family: monospace; font-size: 11px;"><?= htmlspecialchars($r['order_code'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['customer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format($r['weight_kg'], 1) ?> kg</td>
                        <td style="font-weight:600;"><?= formatRupiah($r['total_price']) ?></td>
                        <td>
                            <span style="font-weight:600; color: <?= $r['payment_status'] === 'paid' ? '#386641' : '#ef4444' ?>;">
                                <?= $r['payment_status'] === 'paid' ? 'Lunas' : 'Belum Bayar' ?>
                            </span>
                        </td>
                        <td style="text-transform: uppercase; font-size: 10px;"><?= htmlspecialchars($r['payment_method'] ?? 'cash', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="footer-sign">
        <div class="sign-area">
            <div class="sign-title">Makassar, <?= date('d F Y') ?></div>
            <div class="sign-name"><?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></div>
            <div style="font-size:10px; color:#64748b; margin-top:2px;">Administrator</div>
        </div>
    </div>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                window.print();
            }, 300);
        });
    </script>
</body>
</html>
