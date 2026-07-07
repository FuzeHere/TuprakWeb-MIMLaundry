<?php
/**
 * Konfigurasi Database — MIM Laundry
 * Koneksi PDO ke MySQL dengan dukungan Environment Variables (.env)
 */

/**
 * Memuat file konfigurasi lingkungan (.env) ke dalam environment variables sistem
 *
 * @param string $path Path absolut menuju file .env
 * @return void
 */
function loadEnv(string $path): void {
    if (!file_exists($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue; // Abaikan baris komentar
        }
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $name = trim($parts[0]);
            $value = trim($parts[1]);
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv("{$name}={$value}");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

// Memuat environment variables dari file .env di root proyek
loadEnv(dirname(__DIR__) . '/.env');

// Menentukan konstanta koneksi database dengan fallback nilai default lokal
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'mim_laundry');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') === false ? '' : getenv('DB_PASS'));
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

/**
 * Mendapatkan koneksi database PDO (Singleton)
 * 
 * @return PDO Koneksi database PDO
 */
function getDB(): PDO {
    static $pdo = null;
    
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="font-family:Inter,sans-serif;padding:40px;text-align:center;">
                <h2 style="color:#ef4444;">Database Connection Error</h2>
                <p style="color:#64748b;">Pastikan XAMPP MySQL sudah aktif dan database <strong>mim_laundry</strong> sudah dibuat.</p>
                <p style="color:#94a3b8;font-size:13px;">' . $e->getMessage() . '</p>
            </div>');
        }
    }
    
    return $pdo;
}

// Base URL - dynamically detect base URL relative to document root
if (!defined('BASE_URL')) {
    $baseUrl = '';
    if (isset($_SERVER['DOCUMENT_ROOT'])) {
        $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
        $projectDir = str_replace('\\', '/', realpath(dirname(__DIR__)));
        
        if (strpos($projectDir, $docRoot) === 0) {
            $relative = substr($projectDir, strlen($docRoot));
            $relative = trim(str_replace('\\', '/', $relative), '/');
            if ($relative !== '') {
                $baseUrl = '/' . $relative;
            }
        }
    }
    define('BASE_URL', $baseUrl);
}
