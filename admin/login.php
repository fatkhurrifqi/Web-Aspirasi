<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDB();

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: " . BASE_URL . "/admin/index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($username) && !empty($password)) {
        // Query tabel admin sesuai ERD
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        // Verifikasi password (dukung password_hash bcrypt atau plain text untuk kemudahan testing)
        $is_valid = false;
        if ($admin) {
            if (password_verify($password, $admin['password']) || $admin['password'] === $password) {
                $is_valid = true;
            }
        }

        if ($is_valid) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username']  = $admin['username'];
            setFlash('success', "Selamat datang kembali, " . clean($admin['username']) . "!");
            header("Location: " . BASE_URL . "/admin/index.php");
            exit;
        } else {
            setFlash('error', 'Username atau password admin salah!');
        }
    } else {
        setFlash('error', 'Harap isi username dan password!');
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Sistem Aspirasi Siswa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full">
        <!-- Logo & Brand Header -->
        <div class="text-center mb-8">
            <div class="inline-flex w-14 h-14 rounded-2xl bg-indigo-600 items-center justify-center text-white text-2xl shadow-lg shadow-indigo-500/30 mb-4">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h1 class="text-2xl font-black text-white tracking-tight">Portal Admin Aspirasi</h1>
            <p class="text-xs text-slate-400 mt-1">Sistem Pengelolaan Aspirasi & Keluhan Fasilitas Siswa</p>
        </div>

        <!-- Flash Message -->
        <?php if ($flash): ?>
            <div class="mb-4 p-4 rounded-xl text-xs font-semibold <?= $flash['type'] === 'error' ? 'bg-rose-500/20 text-rose-300 border border-rose-500/30' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' ?>">
                <?= $flash['message'] ?>
            </div>
        <?php endif; ?>

        <!-- Card Login Form -->
        <div class="bg-slate-800 border border-slate-700/80 rounded-3xl p-8 shadow-2xl shadow-black/50">
            <form action="login.php" method="POST" class="space-y-5">
                
                <div>
                    <label for="username" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-2">Username</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                            <i class="fa-solid fa-user"></i>
                        </span>
                        <input type="text" id="username" name="username" required placeholder="admin / rifqi"
                            class="w-full pl-10 pr-4 py-3 rounded-xl bg-slate-900 border border-slate-700 text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-2">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input type="password" id="password" name="password" required placeholder="••••••••"
                            class="w-full pl-10 pr-4 py-3 rounded-xl bg-slate-900 border border-slate-700 text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" name="login"
                        class="w-full py-3.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm shadow-lg shadow-indigo-600/30 transition-all flex items-center justify-center gap-2">
                        <i class="fa-solid fa-right-to-bracket"></i>
                        Masuk Dashboard
                    </button>
                </div>

            </form>

            <div class="mt-6 pt-6 border-t border-slate-700/60 text-center">
                <a href="<?= BASE_URL ?>/index.php" class="text-xs text-indigo-400 hover:text-indigo-300 font-medium inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i>
                    Kembali ke Halaman Siswa
                </a>
            </div>
        </div>

        <div class="text-center mt-6 text-xs text-slate-500">
            Kredensial Default: <strong>admin</strong> / <strong>admin123</strong> atau <strong>rifqi</strong> / <strong>rifqi123</strong>
        </div>
    </div>

</body>
</html>
