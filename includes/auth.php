<?php
/**
 * Authentication & Session Middleware — MIM Laundry
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Memeriksa apakah pengguna sudah login
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Mengambil data profil pengguna yang saat ini sedang login
 */
function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;
    
    $db = getDB();
    $stmt = $db->prepare("SELECT id, name, email, phone, role, address, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/**
 * Mewajibkan login dengan peran (role) tertentu, mengalihkan ke login jika belum sah
 */
function requireLogin(string $role = ''): array {
    if (!isLoggedIn()) {
        $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Silakan login terlebih dahulu.'];
        header('Location: ' . BASE_URL . '/public/login.php');
        exit;
    }
    
    $user = getCurrentUser();
    
    if (!$user) {
        session_destroy();
        header('Location: ' . BASE_URL . '/public/login.php');
        exit;
    }
    
    if ($role && $user['role'] !== $role) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Anda tidak memiliki akses ke halaman ini.'];
        if ($user['role'] === 'admin') {
            header('Location: ' . BASE_URL . '/admin/');
        } else {
            header('Location: ' . BASE_URL . '/customer/');
        }
        exit;
    }
    
    return $user;
}

/**
 * Memproses autentikasi login pengguna berdasarkan email dan password
 */
function loginUser(string $email, string $password): array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Email atau password salah.'];
    }
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['name'];
    
    return [
        'success' => true,
        'role' => $user['role'],
        'message' => 'Login berhasil!'
    ];
}

/**
 * Mendaftarkan pelanggan baru ke dalam sistem
 */
function registerUser(string $name, string $email, string $phone, string $address, string $password): array {
    $db = getDB();
    
    // Check if email already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Email sudah terdaftar.'];
    }
    
    // Validate
    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password minimal 6 karakter.'];
    }
    
    $phone = trim($phone);
    $phoneVal = ($phone === '') ? null : $phone;
    if ($phoneVal !== null && !preg_match('/^08[0-9]+$/', $phoneVal)) {
        return ['success' => false, 'message' => 'Nomor telepon harus diawali dengan 08 dan hanya terdiri dari angka.'];
    }
    
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $db->prepare("INSERT INTO users (name, email, phone, address, password, role) VALUES (?, ?, ?, ?, ?, 'customer')");
    $stmt->execute([$name, $email, $phoneVal, $address, $hashedPassword]);
    
    $userId = $db->lastInsertId();
    
    // Auto login
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_role'] = 'customer';
    $_SESSION['user_name'] = $name;
    
    return ['success' => true, 'message' => 'Registrasi berhasil!'];
}

/**
 * Mengeluarkan pengguna dari sesi (logout) dan mengarahkannya kembali ke login
 */
function logoutUser(): void {
    session_destroy();
    header('Location: ' . BASE_URL . '/public/login.php');
    exit;
}
