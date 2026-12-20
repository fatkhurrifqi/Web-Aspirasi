<?php
require_once __DIR__ . '/../config/database.php';

// Pastikan sesi admin valid
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    setFlash('error', 'Silakan login terlebih dahulu untuk mengakses panel admin.');
    header("Location: " . BASE_URL . "/admin/login.php");
    exit;
}
