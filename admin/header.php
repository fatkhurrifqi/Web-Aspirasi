<?php
// Tahan output (buffering) agar redirect header("Location: ...") di halaman
// admin tetap berfungsi walau HTML header/sidebar sudah dicetak lebih dulu.
ob_start();

require_once __DIR__ . '/auth.php';
$pdo = getDB();
$flash = getFlash();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $admin_title ?? 'Panel Admin' ?> - Sistem Aspirasi Siswa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col md:flex-row antialiased">

    <!-- Sidebar Admin -->
    <aside class="w-full md:w-64 bg-slate-900 text-white flex flex-col justify-between shrink-0 min-h-screen">
        <div>
            <!-- Brand -->
            <div class="p-6 border-b border-slate-800 flex items-center justify-between">
                <a href="index.php" class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-indigo-600 flex items-center justify-center text-white shadow-md shadow-indigo-500/20">
                        <i class="fa-solid fa-gauge-high"></i>
                    </div>
                    <div>
                        <span class="font-extrabold text-base tracking-tight text-white block">Admin Panel</span>
                        <span class="text-[10px] text-slate-400 uppercase tracking-widest font-semibold">Aspirasi Sekolah</span>
                    </div>
                </a>
            </div>

            <!-- Nav Items -->
            <nav class="p-4 space-y-1.5 text-xs font-semibold">
                <a href="index.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all <?= $current_page === 'index.php' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                    <i class="fa-solid fa-chart-pie w-4 text-center"></i>
                    Dashboard Overview
                </a>

                <a href="aspirasi.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all <?= $current_page === 'aspirasi.php' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                    <i class="fa-solid fa-list-check w-4 text-center"></i>
                    Kelola Aspirasi
                </a>

                <a href="siswa.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all <?= $current_page === 'siswa.php' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                    <i class="fa-solid fa-user-graduate w-4 text-center"></i>
                    Data Siswa
                </a>

                <a href="kategori.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all <?= $current_page === 'kategori.php' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                    <i class="fa-solid fa-tags w-4 text-center"></i>
                    Kategori Aspirasi
                </a>

                <a href="users.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all <?= $current_page === 'users.php' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                    <i class="fa-solid fa-users-gear w-4 text-center"></i>
                    Kelola Admin
                </a>

                <a href="laporan.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all <?= $current_page === 'laporan.php' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                    <i class="fa-solid fa-print w-4 text-center"></i>
                    Cetak Rekap Laporan
                </a>
            </nav>
        </div>

        <!-- User Info / Logout -->
        <div class="p-4 border-t border-slate-800">
            <div class="flex items-center justify-between mb-3 px-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-slate-700 flex items-center justify-center text-xs font-bold text-indigo-400">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-slate-200 block truncate w-28"><?= clean($_SESSION['admin_username']) ?></span>
                        <span class="text-[10px] text-emerald-400 flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Online
                        </span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <a href="<?= BASE_URL ?>/index.php" target="_blank" class="px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-[11px] font-semibold text-center transition-colors">
                    <i class="fa-solid fa-arrow-up-right-from-square mr-1 text-[10px]"></i>Web Siswa
                </a>
                <a href="logout.php" class="px-3 py-2 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-[11px] font-semibold text-center transition-colors">
                    <i class="fa-solid fa-arrow-right-from-bracket mr-1 text-[10px]"></i>Logout
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Content Panel -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">
        
        <!-- Topbar -->
        <header class="bg-white border-b border-slate-200 sticky top-0 z-30 px-6 py-4 flex items-center justify-between">
            <div>
                <h1 class="text-lg font-bold text-slate-800"><?= $admin_title ?? 'Dashboard Admin' ?></h1>
                <p class="text-xs text-slate-400">Sistem Pengaduan Siswa Sesuai Skema Database ERD</p>
            </div>

            <div class="flex items-center gap-3">
                <span class="text-xs font-medium text-slate-500">
                    <i class="fa-regular fa-calendar mr-1"></i><?= date('d M Y') ?>
                </span>
            </div>
        </header>

        <!-- Flash Notice -->
        <?php if ($flash): ?>
            <div class="px-6 pt-4">
                <div class="p-4 rounded-xl border flex items-center justify-between <?= $flash['type'] === 'success' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200' ?>">
                    <div class="flex items-center gap-3 text-xs font-semibold">
                        <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check text-emerald-500' : 'fa-circle-exclamation text-rose-500' ?> text-base"></i>
                        <span><?= $flash['message'] ?></span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Page Body Content -->
        <main class="p-6 flex-1">
