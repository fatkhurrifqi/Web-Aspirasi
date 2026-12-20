<?php
$admin_title = "Dashboard Utama";
require_once __DIR__ . '/header.php';

// Quick Status Update from Dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id_aspirasi = filter_input(INPUT_POST, 'id_aspirasi', FILTER_VALIDATE_INT);
    $new_status  = clean($_POST['status'] ?? '');

    if ($id_aspirasi && in_array($new_status, ['Menunggu', 'Proses', 'Selesai'])) {
        $stmt = $pdo->prepare("UPDATE aspirasi SET status = ?, updated_at = NOW() WHERE id_aspirasi = ?");
        $stmt->execute([$new_status, $id_aspirasi]);
        setFlash('success', "Status Aspirasi #ASP-" . str_pad($id_aspirasi, 4, '0', STR_PAD_LEFT) . " berhasil diperbarui menjadi '$new_status'!");
        header("Location: " . BASE_URL . "/admin/index.php");
        exit;
    }
}

// Data Hitungan
$total_aspirasi = $pdo->query("SELECT COUNT(*) FROM input_aspirasi")->fetchColumn();
$total_menunggu = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'Menunggu'")->fetchColumn();
$total_proses   = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'Proses'")->fetchColumn();
$total_selesai  = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'Selesai'")->fetchColumn();
$total_siswa    = $pdo->query("SELECT COUNT(*) FROM siswa")->fetchColumn();
$total_kategori = $pdo->query("SELECT COUNT(*) FROM kategori")->fetchColumn();

// Distribusi Per Kategori
$query_kat_stat = "
    SELECT k.ket_kategori, COUNT(ia.id_pelaporan) as total
    FROM kategori k
    LEFT JOIN input_aspirasi ia ON k.id_kategori = ia.id_kategori
    GROUP BY k.id_kategori, k.ket_kategori
    ORDER BY total DESC
";
$kat_stats = $pdo->query($query_kat_stat)->fetchAll();

// Aspirasi Terbaru
$query_latest = "
    SELECT 
        ia.id_pelaporan, ia.nis, ia.lokasi, ia.ket, ia.foto, ia.created_at,
        s.kelas,
        k.ket_kategori,
        a.id_aspirasi, a.status, a.feedback
    FROM input_aspirasi ia
    JOIN siswa s ON ia.nis = s.nis
    JOIN kategori k ON ia.id_kategori = k.id_kategori
    JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi
    ORDER BY ia.id_pelaporan DESC
    LIMIT 6
";
$latest_aspirasi = $pdo->query($query_latest)->fetchAll();
?>

<!-- Stat Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Masuk</span>
            <p class="text-2xl font-black text-slate-900 mt-1"><?= number_format($total_aspirasi) ?></p>
            <span class="text-[11px] text-slate-500">Seluruh pengaduan</span>
        </div>
        <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
            <i class="fa-solid fa-bullhorn"></i>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-amber-600">Menunggu</span>
            <p class="text-2xl font-black text-amber-600 mt-1"><?= number_format($total_menunggu) ?></p>
            <span class="text-[11px] text-slate-500">Perlu ditindaklanjuti</span>
        </div>
        <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
            <i class="fa-solid fa-clock-rotate-left"></i>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Dalam Proses</span>
            <p class="text-2xl font-black text-blue-600 mt-1"><?= number_format($total_proses) ?></p>
            <span class="text-[11px] text-slate-500">Sedang dikerjakan</span>
        </div>
        <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
            <i class="fa-solid fa-screwdriver-wrench"></i>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Selesai</span>
            <p class="text-2xl font-black text-emerald-600 mt-1"><?= number_format($total_selesai) ?></p>
            <span class="text-[11px] text-slate-500">Tuntas diperbaiki</span>
        </div>
        <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
            <i class="fa-solid fa-circle-check"></i>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    
    <!-- Tabel Aspirasi Terbaru -->
    <div class="lg:col-span-8 bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-base font-bold text-slate-900">Aspirasi Masuk Terbaru</h2>
                <p class="text-xs text-slate-400">Perbarui status laporan langsung dari dashboard</p>
            </div>
            <a href="aspirasi.php" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1">
                Lihat Semua <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Kode / Waktu</th>
                        <th class="py-3 px-4">Siswa</th>
                        <th class="py-3 px-4">Kategori & Keluhan</th>
                        <th class="py-3 px-4">Status & Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($latest_aspirasi)): ?>
                        <tr>
                            <td colspan="4" class="py-8 text-center text-slate-400">Belum ada aspirasi tersimpan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($latest_aspirasi as $item): ?>
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3.5 px-4">
                                    <span class="font-bold text-slate-800">#ASP-<?= str_pad($item['id_pelaporan'], 4, '0', STR_PAD_LEFT) ?></span>
                                    <span class="block text-[10px] text-slate-400"><?= date('d M H:i', strtotime($item['created_at'])) ?></span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="font-semibold text-slate-800"><?= $item['nis'] ?></span>
                                    <span class="block text-[11px] text-slate-500"><?= clean($item['kelas']) ?></span>
                                </td>
                                <td class="py-3.5 px-4 max-w-xs">
                                    <span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold text-[10px] mb-1">
                                        <?= clean($item['ket_kategori']) ?>
                                    </span>
                                    <p class="font-medium text-slate-700 truncate"><?= clean($item['ket']) ?></p>
                                    <span class="text-[10px] text-slate-400"><i class="fa-solid fa-location-dot mr-1"></i><?= clean($item['lokasi']) ?></span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <form action="index.php" method="POST" class="inline-flex items-center gap-1.5">
                                        <input type="hidden" name="id_aspirasi" value="<?= $item['id_aspirasi'] ?>">
                                        <select name="status" onchange="this.form.submit()"
                                            class="text-xs font-bold py-1 px-2 rounded-lg border border-slate-200 cursor-pointer
                                                <?= $item['status'] === 'Menunggu' ? 'bg-amber-50 text-amber-700 border-amber-200' : 
                                                   ($item['status'] === 'Proses' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200') ?>">
                                            <option value="Menunggu" <?= $item['status'] === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                                            <option value="Proses" <?= $item['status'] === 'Proses' ? 'selected' : '' ?>>Proses</option>
                                            <option value="Selesai" <?= $item['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                    
                                    <?php if ($item['feedback'] > 0): ?>
                                        <div class="mt-1 flex items-center gap-0.5 text-amber-500 text-[10px]">
                                            <i class="fa-solid fa-star"></i> <?= $item['feedback'] ?>/5 (Rating)
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Ringkasan Kategori & Info Database -->
    <div class="lg:col-span-4 space-y-6">
        
        <!-- Distribusi Kategori -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 mb-4 flex items-center justify-between">
                <span>Statistik Kategori</span>
                <a href="kategori.php" class="text-xs text-indigo-600 font-semibold hover:underline">Kelola</a>
            </h3>

            <div class="space-y-3">
                <?php foreach ($kat_stats as $ks): ?>
                    <?php
                    $pct = $total_aspirasi > 0 ? round(($ks['total'] / $total_aspirasi) * 100) : 0;
                    ?>
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-medium text-slate-700"><?= clean($ks['ket_kategori']) ?></span>
                            <span class="font-bold text-slate-900"><?= $ks['total'] ?> Lap (<?= $pct ?>%)</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                            <div class="bg-indigo-600 h-1.5 rounded-full" style="width: <?= $pct ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Info Skema ERD -->
        <div class="bg-gradient-to-br from-indigo-900 to-slate-900 rounded-2xl p-6 text-white shadow-md">
            <div class="flex items-center gap-2 text-indigo-400 text-xs font-bold uppercase tracking-wider mb-2">
                <i class="fa-solid fa-database"></i> Skema Relasi Database
            </div>
            <h4 class="text-sm font-bold text-white mb-2">ERD "Gambar Kerja" Active</h4>
            <ul class="text-[11px] text-slate-300 space-y-1.5 mb-4">
                <li>&bull; <strong class="text-white">admin</strong>: Username, password</li>
                <li>&bull; <strong class="text-white">siswa</strong>: nis, kelas</li>
                <li>&bull; <strong class="text-white">kategori</strong>: id_kategori, ket_kategori</li>
                <li>&bull; <strong class="text-white">input_aspirasi</strong>: id_pelaporan, nis, id_kategori, lokasi, ket</li>
                <li>&bull; <strong class="text-white">aspirasi</strong>: id_aspirasi, status, id_kategori, feedback</li>
            </ul>
            <div class="text-[11px] text-indigo-300 border-t border-slate-700/80 pt-3">
                Total Siswa: <strong><?= $total_siswa ?></strong> &bull; Total Kategori: <strong><?= $total_kategori ?></strong>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
