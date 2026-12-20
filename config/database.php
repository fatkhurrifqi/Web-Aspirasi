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


/**
 * Helper Upload Video Bukti
 * Format: mp4, webm, mov. Maksimal 30 MB.
 * Mengembalikan [nama_file|null, pesan_error|null]
 */
define('VIDEO_MAX_BYTES', 30 * 1024 * 1024);

function uploadVideo(?array $file): array {
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null]; // tidak ada video (opsional)
    }

    $err = $file['error'];
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return [null, 'Ukuran video melebihi batas yang diizinkan server (maks 30 MB).'];
    }
    if ($err !== UPLOAD_ERR_OK) {
        return [null, 'Upload video gagal (kode error ' . (int)$err . ').'];
    }
    if ($file['size'] > VIDEO_MAX_BYTES) {
        return [null, 'Ukuran video maksimal 30 MB.'];
    }

    $allowed = [
        'mp4'  => ['video/mp4', 'video/x-m4v'],
        'webm' => ['video/webm'],
        'mov'  => ['video/quicktime'],
    ];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($allowed[$ext])) {
        return [null, 'Format video tidak didukung. Gunakan MP4, WEBM, atau MOV.'];
    }

    // Verifikasi isi file (bukan hanya ekstensi)
    if (class_exists('finfo')) {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, $allowed[$ext], true)) {
            return [null, 'Isi file bukan video yang valid.'];
        }
    }

    $name = 'video_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $name)) {
        return [null, 'Gagal menyimpan video ke server.'];
    }
    return [$name, null];
}

/**
 * Hapus file di folder uploads (aman terhadap path traversal)
 */
function hapusUpload(?string $name): void {
    if ($name && preg_match('/^[A-Za-z0-9_.\-]+$/', $name)) {
        $path = __DIR__ . '/../uploads/' . $name;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
