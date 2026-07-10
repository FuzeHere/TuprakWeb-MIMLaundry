<?php
/**
 * Test Runner — MIM Laundry
 * Menguji fungsionalitas inti aplikasi secara otomatis (TDD/Unit Testing)
 */

// Aktifkan reporting error
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Muat komponen-komponen utama
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Inisialisasi session jika belum aktif untuk testing auth
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$passCount = 0;
$failCount = 0;

/**
 * Membandingkan nilai ekspektasi dan nilai riil (Assert Equals)
 */
function assertEquals($expected, $actual, $message = '') {
    global $passCount, $failCount;
    if ($expected === $actual) {
        $passCount++;
        echo "  [PASS] $message\n";
    } else {
        $failCount++;
        echo "  [FAIL] $message\n";
        echo "         Diharapkan: " . var_export($expected, true) . "\n";
        echo "         Diterima:   " . var_export($actual, true) . "\n";
    }
}

/**
 * Memastikan nilai bernilai true (Assert True)
 */
function assertTrue($condition, $message = '') {
    assertEquals(true, $condition, $message);
}

/**
 * Memastikan nilai bernilai false (Assert False)
 */
function assertFalse($condition, $message = '') {
    assertEquals(false, $condition, $message);
}

// ====================================================
// JALANKAN PENGUJIAN
// ====================================================

echo "=== Menjalankan Test Suite MIM Laundry ===\n\n";

// 1. Pengujian Database
echo "1. Menguji Koneksi Database:\n";
try {
    $db = getDB();
    assertTrue($db instanceof PDO, "Koneksi getDB() mengembalikan objek PDO");
} catch (Exception $e) {
    global $failCount;
    $failCount++;
    echo "  [FAIL] Koneksi getDB() melempar eksepsi: " . $e->getMessage() . "\n";
}

// 2. Pengujian Helper Functions
echo "\n2. Menguji Fungsi Pembantu (includes/functions.php):\n";

// Menguji fungsi sanitize()
assertEquals('Bersih', sanitize('  Bersih  '), "sanitize() memotong spasi luar (trim)");
assertEquals('&lt;script&gt;', sanitize('<script>'), "sanitize() menyandikan karakter HTML (XSS protection)");
assertEquals('', sanitize(null), "sanitize() menangani nilai NULL dengan aman");

// Menguji fungsi formatRupiah()
assertEquals('Rp 1.000', formatRupiah(1000), "formatRupiah() memformat ribuan dengan tanda titik");
assertEquals('Rp 12.500.000', formatRupiah(12500000), "formatRupiah() memformat nominal besar");

// Menguji fungsi getStatusLabel()
assertEquals('Menunggu', getStatusLabel('pending'), "getStatusLabel('pending') -> 'Menunggu'");
assertEquals('Dicuci', getStatusLabel('washing'), "getStatusLabel('washing') -> 'Dicuci'");
assertEquals('Unknown', getStatusLabel('unknown'), "getStatusLabel('unknown') -> 'Unknown' (fallback)");

// Menguji fungsi getStatusStep()
assertEquals(0, getStatusStep('pending'), "getStatusStep('pending') -> 0");
assertEquals(1, getStatusStep('washing'), "getStatusStep('washing') -> 1");
assertEquals(5, getStatusStep('delivered'), "getStatusStep('delivered') -> 5");

// 3. Pengujian Otentikasi
echo "\n3. Menguji Sistem Otentikasi (includes/auth.php):\n";

// Reset session untuk test
$_SESSION = [];

assertFalse(isLoggedIn(), "isLoggedIn() mengembalikan false saat session kosong");

// Simulasikan login
$_SESSION['user_id'] = 999;
$_SESSION['user_role'] = 'customer';
$_SESSION['user_name'] = 'Test User';

assertTrue(isLoggedIn(), "isLoggedIn() mengembalikan true setelah session diisi");

// Bersihkan session
$_SESSION = [];

// 4. Pengujian Fitur Kapasitas, Estimasi & Validasi Telepon
echo "\n4. Menguji Kapasitas, Estimasi & Validasi No Telepon:\n";

// Menguji regex no telepon
assertTrue((bool)preg_match('/^08[0-9]+$/', '081234567890'), "Format nomor telepon valid '081234567890' terdeteksi cocok");
assertFalse((bool)preg_match('/^08[0-9]+$/', '1234567890'), "Format nomor telepon tidak valid '1234567890' terdeteksi salah");
assertFalse((bool)preg_match('/^08[0-9]+$/', '08abc123'), "Format nomor telepon mengandung huruf '08abc123' terdeteksi salah");

// Menguji helper pengaturan
setSetting('testing_setting_key', 'test_value');
assertEquals('test_value', getSetting('testing_setting_key'), "setSetting() dan getSetting() menyimpan & membaca nilai dengan benar");

// Menguji penambahan menit kerja (Toko buka 8:00 - 22:00 = 14 jam = 840 menit sehari)
$baseTime = new DateTime('2026-07-10 10:00:00');
// 90 menit dari pukul 10:00 adalah pukul 11:30
$estTime = addWorkingMinutes($baseTime, 90);
assertEquals('2026-07-10 11:30:00', $estTime->format('Y-m-d H:i:s'), "addWorkingMinutes() menghitung waktu penyelesaian di hari yang sama dengan benar");

// Jika ditambahkan 840 menit (1 hari penuh operasional), dari pukul 10:00, harusnya melompat ke besok pukul 10:00
$estTime2 = addWorkingMinutes($baseTime, 840);
assertEquals('2026-07-11 10:00:00', $estTime2->format('Y-m-d H:i:s'), "addWorkingMinutes() memindahkan estimasi ke hari berikutnya saat melewati batas jam tutup");

// Ringkasan Hasil
echo "\n========================================\n";
echo "HASIL PENGUJIAN:\n";
echo "Total Berhasil: $passCount\n";
echo "Total Gagal:    $failCount\n";
echo "========================================\n";

if ($failCount > 0) {
    exit(1);
} else {
    exit(0);
}
