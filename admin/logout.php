<?php
require_once __DIR__ . '/../config/database.php';

unset($_SESSION['admin_logged_in']);
unset($_SESSION['admin_username']);
setFlash('info', 'Anda telah berhasil keluar (logout).');

header("Location: " . BASE_URL . "/admin/login.php");
exit;
