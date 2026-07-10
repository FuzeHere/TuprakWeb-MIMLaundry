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
            
            // Selalu set/override ke $_ENV dan $_SERVER agar terjamin terbaca di hostingan
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
            
            if (function_exists('putenv')) {
                @putenv("{$name}={$value}");
            }
        }
    }
}

// Memuat environment variables dari file .env di root proyek
loadEnv(dirname(__DIR__) . '/.env');

/**
 * Mendapatkan nilai environment variable secara aman dengan fallback
 */
function getEnvVar(string $name, $default = null) {
    if (isset($_ENV[$name]) && $_ENV[$name] !== '') {
        return $_ENV[$name];
    }
    if (isset($_SERVER[$name]) && $_SERVER[$name] !== '') {
        return $_SERVER[$name];
    }
    $val = getenv($name);
    return ($val !== false && $val !== '') ? $val : $default;
}

// Menentukan konstanta koneksi database dengan fallback nilai default lokal
define('DB_HOST', getEnvVar('DB_HOST', 'localhost'));
define('DB_NAME', getEnvVar('DB_NAME', 'mim_laundry'));
define('DB_USER', getEnvVar('DB_USER', 'root'));
define('DB_PASS', getEnvVar('DB_PASS', ''));
define('DB_CHARSET', getEnvVar('DB_CHARSET', 'utf8mb4'));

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
            
            // Auto run migrations
            static $migrated = false;
            if (!$migrated) {
                $migrated = true;
                
                // 1. Create settings table if not exists
                $pdo->exec("
                    CREATE TABLE IF NOT EXISTS settings (
                        setting_key VARCHAR(50) PRIMARY KEY,
                        setting_value VARCHAR(255) NOT NULL,
                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB;
                ");
                
                // 2. Insert default setting if not exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM settings WHERE setting_key = 'washing_machines_count'");
                $stmt->execute();
                if ($stmt->fetchColumn() == 0) {
                    $pdo->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('washing_machines_count', '3')");
                }
                
                // 3. Update non-compliant phone numbers to NULL
                $pdo->exec("UPDATE users SET phone = NULL WHERE phone IS NOT NULL AND phone NOT REGEXP '^08[0-9]+$'");
                
                // 4. Update estimated_done to DATETIME in orders if not already done
                $colType = $pdo->query("
                    SELECT DATA_TYPE 
                    FROM INFORMATION_SCHEMA.COLUMNS 
                    WHERE TABLE_SCHEMA = DATABASE() 
                      AND TABLE_NAME = 'orders' 
                      AND COLUMN_NAME = 'estimated_done'
                ")->fetchColumn();
                if ($colType === 'date') {
                    $pdo->exec("ALTER TABLE orders MODIFY COLUMN estimated_done DATETIME DEFAULT NULL");
                }

                // 5. Add check constraint on users.phone if not exists
                $checkConstraint = $pdo->query("
                    SELECT COUNT(*) 
                    FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
                    WHERE TABLE_SCHEMA = DATABASE() 
                      AND TABLE_NAME = 'users' 
                      AND CONSTRAINT_NAME = 'chk_phone_number'
                ")->fetchColumn();
                
                if ($checkConstraint == 0) {
                    try {
                        $pdo->exec("ALTER TABLE users ADD CONSTRAINT chk_phone_number CHECK (phone REGEXP '^08[0-9]+$')");
                    } catch (PDOException $ex) {
                        // Fail silently if DB version doesn't support CHECK constraints (MySQL < 8.0.16)
                    }
                }
            }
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
