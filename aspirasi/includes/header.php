<?php
require_once __DIR__ . '/../config/database.php';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Sistem Aspirasi & Pengaduan Siswa' ?></title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eef2ff',
                            100: '#e0e7ff',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                        }
                    }
                }
            }
        }
    </script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">

    <!-- Navbar -->
    <header class="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Logo & Brand -->
                <a href="<?= BASE_URL ?>/index.php" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 to-violet-500 flex items-center justify-center text-white shadow-md shadow-indigo-200 group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-bullhorn text-lg"></i>
                    </div>
                    <div>
                        <span class="text-lg font-bold bg-gradient-to-r from-indigo-600 to-violet-600 bg-clip-text text-transparent">AspirasiSiswa</span>
                        <span class="block text-[10px] font-semibold tracking-wider uppercase text-slate-400">Portal Pengaduan Sekolah</span>
                    </div>
                </a>

                <!-- Navigation Links -->
                <nav class="hidden md:flex items-center gap-1">
                    <a href="<?= BASE_URL ?>/index.php" class="px-3 py-2 text-sm font-medium rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-slate-100 transition-colors">
                        <i class="fa-solid fa-home mr-1.5 opacity-70"></i>Beranda
                    </a>
                    <a href="<?= BASE_URL ?>/index.php#form-aspirasi" class="px-3 py-2 text-sm font-medium rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-slate-100 transition-colors">
                        <i class="fa-solid fa-paper-plane mr-1.5 opacity-70"></i>Tulis Aspirasi
                    </a>
                    <a href="<?= BASE_URL ?>/tracking.php" class="px-3 py-2 text-sm font-medium rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-slate-100 transition-colors">
                        <i class="fa-solid fa-magnifying-glass mr-1.5 opacity-70"></i>Lacak Aspirasi
                    </a>
                    <a href="<?= BASE_URL ?>/index.php#statistik" class="px-3 py-2 text-sm font-medium rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-slate-100 transition-colors">
                        <i class="fa-solid fa-chart-simple mr-1.5 opacity-70"></i>Statistik
                    </a>
                </nav>

                <!-- Admin Action (Dihapus agar siswa tidak bisa akses menu admin) -->
                <!-- Bagian tombol admin telah dinonaktifkan -->
            </div>
        </div>
    </header>

    <!-- Flash Notification -->
    <?php if ($flash): ?>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <?php
            $bg = $flash['type'] === 'success' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 
                 ($flash['type'] === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-blue-50 text-blue-800 border-blue-200');
            $icon = $flash['type'] === 'success' ? 'fa-circle-check text-emerald-500' : 
                   ($flash['type'] === 'error' ? 'fa-circle-exclamation text-rose-500' : 'fa-circle-info text-blue-500');
            ?>
            <div class="p-4 rounded-xl border flex items-center justify-between <?= $bg ?> shadow-sm">
                <div class="flex items-center gap-3">
                    <i class="fa-solid <?= $icon ?> text-xl"></i>
                    <p class="text-sm font-medium"><?= $flash['message'] ?></p>
                </div>
                <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Content Container -->
    <main class="flex-grow">
