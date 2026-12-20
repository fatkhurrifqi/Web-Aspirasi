<?php
/**
 * Konfigurasi Database & Helper
 * Sistem Pengaduan & Aspirasi Siswa
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'aspirasi_sekolah');
define('DB_USER', 'root');
define('DB_PASS', '');

// Base URL deteksi otomatis
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? '192.168.111.129';
$script_name = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$script_dir = str_replace('\\', '/', dirname($script_name));
$script_dir = ($script_dir === '/' || $script_dir === '.') ? '' : $script_dir;

$base_url = rtrim($protocol . $host . $script_dir, '/');
if (substr($base_url, -6) === '/admin') {
    $base_url = substr($base_url, 0, -6);
}
define('BASE_URL', $base_url);

/**
 * Koneksi Database PDO Singleton
 */
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            die("Koneksi Database Gagal: " . $e->getMessage());
        }
    }
    return $pdo;
}

/**
 * Helper Sanitize Input
 */
function clean($data) {
    return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Flash Message Helper
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // success, error, warning, info
        'message' => $message
    ];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
