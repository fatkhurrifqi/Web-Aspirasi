<?php
require_once __DIR__ . '/config/database.php';
$pdo = getDB();

// Handle Submit Feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    $id_aspirasi = filter_input(INPUT_POST, 'id_aspirasi', FILTER_VALIDATE_INT);
    $rating      = filter_input(INPUT_POST, 'feedback', FILTER_VALIDATE_INT);

    if ($id_aspirasi && $rating >= 1 && $rating <= 5) {
        $stmt = $pdo->prepare("UPDATE aspirasi SET feedback = ?, updated_at = NOW() WHERE id_aspirasi = ? AND status = 'Selesai'");
        $stmt->execute([$rating, $id_aspirasi]);
        setFlash('success', 'Terima kasih! Penilaian kepuasan (Feedback) Anda berhasil disimpan.');
    } else {
        setFlash('error', 'Feedback tidak valid atau aspirasi belum selesai.');
    }
    header("Location: tracking.php?id=" . $id_aspirasi);
    exit;
}

// Pencarian
$search_id  = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$search_nis = filter_input(INPUT_GET, 'nis', FILTER_VALIDATE_INT);

$results = [];
if ($search_id) {
    $stmt = $pdo->prepare("
        SELECT 
            ia.id_pelaporan, ia.nis, ia.lokasi, ia.ket, ia.foto, ia.video, ia.created_at,
            s.kelas,
            k.id_kategori, k.ket_kategori,
            a.id_aspirasi, a.status, a.feedback, a.updated_at
        FROM input_aspirasi ia
        JOIN siswa s ON ia.nis = s.nis
        JOIN kategori k ON ia.id_kategori = k.id_kategori
        JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi
        WHERE ia.id_pelaporan = ?
    ");
    $stmt->execute([$search_id]);
    $results = $stmt->fetchAll();
} elseif ($search_nis) {
    $stmt = $pdo->prepare("
        SELECT 
            ia.id_pelaporan, ia.nis, ia.lokasi, ia.ket, ia.foto, ia.video, ia.created_at,
            s.kelas,
            k.id_kategori, k.ket_kategori,
            a.id_aspirasi, a.status, a.feedback, a.updated_at
        FROM input_aspirasi ia
        JOIN siswa s ON ia.nis = s.nis
        JOIN kategori k ON ia.id_kategori = k.id_kategori
        JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi
        WHERE ia.nis = ?
        ORDER BY ia.id_pelaporan DESC
    ");
    $stmt->execute([$search_nis]);
    $results = $stmt->fetchAll();
}

// Ambil komentar feedback dari admin untuk setiap hasil
$komentar_map = [];
if (!empty($results)) {
    $ids = array_column($results, 'id_pelaporan');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmtK = $pdo->prepare("SELECT id_aspirasi, admin_username, komentar, created_at FROM komentar_feedback WHERE id_aspirasi IN ($in) ORDER BY created_at ASC, id_komentar ASC");
    $stmtK->execute($ids);
    foreach ($stmtK->fetchAll() as $k) {
        $komentar_map[$k['id_aspirasi']][] = $k;
    }
}

$page_title = "Lacak Status Aspirasi Siswa";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

    <!-- Header Box -->
    <div class="text-center max-w-xl mx-auto mb-10">
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600 bg-indigo-50 px-3 py-1 rounded-full">Pelacakan Transparan</span>
        <h1 class="text-3xl font-extrabold text-slate-900 mt-3">Lacak Status Aspirasi</h1>
        <p class="text-sm text-slate-500 mt-2">Cek tindak lanjut laporan pengaduan Anda dengan memasukkan Kode Pelaporan atau NIS.</p>
    </div>

    <!-- Search Form -->
    <div class="bg-white rounded-2xl p-6 shadow-md border border-slate-200 mb-10">
        <form action="tracking.php" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-4">
            
            <div class="sm:col-span-5">
                <label for="id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Kode Pelaporan</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-hashtag text-xs"></i>
                    </span>
                    <input type="number" id="id" name="id" value="<?= $search_id ?? '' ?>" placeholder="Contoh: 1"
                        class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600">
                </div>
            </div>

            <div class="sm:col-span-5">
                <label for="nis" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Atau Cari via NIS Siswa</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-id-card text-xs"></i>
                    </span>
                    <input type="number" id="nis" name="nis" value="<?= $search_nis ?? '' ?>" placeholder="Contoh: 1001"
                        class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600">
                </div>
            </div>

            <div class="sm:col-span-2 flex items-end">
                <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 text-white font-bold text-sm shadow hover:bg-indigo-700 transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Cari
                </button>
            </div>

        </form>
    </div>

    <!-- Results Section -->
    <?php if (($search_id || $search_nis) && empty($results)): ?>
        <div class="bg-white rounded-2xl p-10 text-center border border-slate-200">
            <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center mx-auto text-slate-400 text-2xl mb-4">
                <i class="fa-solid fa-file-circle-question"></i>
            </div>
            <h3 class="text-base font-bold text-slate-800">Aspirasi Tidak Ditemukan</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Pastikan Kode Pelaporan (#ASP-XXXX) atau NIS yang Anda masukkan sudah benar dan terdaftar di sistem.</p>
        </div>
    <?php elseif (!empty($results)): ?>
        
        <div class="space-y-8">
            <?php foreach ($results as $row): ?>
                <?php
                // Progress status logic
                $status = $row['status'];
                $is_menunggu = true;
                $is_proses   = ($status === 'Proses' || $status === 'Selesai');
                $is_selesai  = ($status === 'Selesai');
                ?>

                <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/50 border border-slate-200 overflow-hidden relative">
                    
                    <!-- Top Bar Details -->
                    <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-slate-100">
                        <div>
                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Kode Pelaporan</span>
                            <h2 class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5">
                                #ASP-<?= str_pad($row['id_pelaporan'], 4, '0', STR_PAD_LEFT) ?>
                            </h2>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider
                                <?= $status === 'Menunggu' ? 'bg-amber-100 text-amber-700 border border-amber-200' : 
                                   ($status === 'Proses' ? 'bg-blue-100 text-blue-700 border border-blue-200' : 'bg-emerald-100 text-emerald-700 border border-emerald-200') ?>">
                                Status: <?= $status ?>
                            </span>
                        </div>
                    </div>

                    <!-- Visual Timeline Stepper -->
                    <div class="py-8">
                        <div class="relative flex items-center justify-between w-full max-w-2xl mx-auto">
                            <!-- Background line -->
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-full h-1 bg-slate-100 -z-0"></div>
                            <!-- Active progress line -->
                            <div class="absolute left-0 top-1/2 -translate-y-1/2 h-1 bg-indigo-600 transition-all duration-500 -z-0"
                                style="width: <?= $status === 'Menunggu' ? '15%' : ($status === 'Proses' ? '50%' : '100%') ?>;"></div>

                            <!-- Step 1: Menunggu -->
                            <div class="relative z-10 flex flex-col items-center bg-white px-2">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold shadow-md
                                    <?= $is_menunggu ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-500' ?>">
                                    <i class="fa-solid fa-clock"></i>
                                </div>
                                <span class="text-xs font-bold text-slate-800 mt-2">Menunggu</span>
                                <span class="text-[10px] text-slate-400">Verifikasi Sistem</span>
                            </div>

                            <!-- Step 2: Proses -->
                            <div class="relative z-10 flex flex-col items-center bg-white px-2">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold shadow-md
                                    <?= $is_proses ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-500' ?>">
                                    <i class="fa-solid fa-screwdriver-wrench"></i>
                                </div>
                                <span class="text-xs font-bold text-slate-800 mt-2">Proses</span>
                                <span class="text-[10px] text-slate-400">Tindak Lanjut Admin</span>
                            </div>

                            <!-- Step 3: Selesai -->
                            <div class="relative z-10 flex flex-col items-center bg-white px-2">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold shadow-md
                                    <?= $is_selesai ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-500' ?>">
                                    <i class="fa-solid fa-circle-check"></i>
                                </div>
                                <span class="text-xs font-bold text-slate-800 mt-2">Selesai</span>
                                <span class="text-[10px] text-slate-400">Tuntas Diperbaiki</span>
                            </div>
                        </div>
                    </div>

                    <!-- Information Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-slate-50 p-6 rounded-2xl border border-slate-100">
                        <div class="space-y-4">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Identitas Siswa</span>
                                <p class="text-sm font-semibold text-slate-800 mt-0.5">
                                    NIS: <?= clean($row['nis']) ?> &bull; Kelas: <?= clean($row['kelas']) ?>
                                </p>
                            </div>

                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kategori Aspirasi</span>
                                <p class="text-sm font-semibold text-indigo-600 mt-0.5">
                                    <i class="fa-solid fa-tag text-xs mr-1"></i><?= clean($row['ket_kategori']) ?>
                                </p>
                            </div>

                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Lokasi</span>
                                <p class="text-sm font-semibold text-slate-800 mt-0.5">
                                    <i class="fa-solid fa-location-dot text-rose-500 mr-1"></i><?= clean($row['lokasi']) ?>
                                </p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Keterangan / Keluhan</span>
                                <p class="text-sm font-medium text-slate-700 bg-white p-3 rounded-xl border border-slate-200 mt-0.5">
                                    <?= clean($row['ket']) ?>
                                </p>
                            </div>

                            <?php if (!empty($row['foto'])): ?>
                                <div>
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Foto Bukti Terlampir</span>
                                    <div class="mt-1">
                                        <a href="uploads/<?= clean($row['foto']) ?>" target="_blank" class="inline-block group">
                                            <img src="uploads/<?= clean($row['foto']) ?>" alt="Bukti" class="w-32 h-20 object-cover rounded-xl border border-slate-200 group-hover:opacity-90 shadow-sm transition-opacity">
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($row['video'])): ?>
                                <div>
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Video Bukti Terlampir</span>
                                    <div class="mt-1">
                                        <video controls preload="metadata" class="w-full max-w-xs rounded-xl border border-slate-200 bg-black shadow-sm">
                                            <source src="uploads/<?= clean($row['video']) ?>">
                                            Browser Anda tidak mendukung pemutar video.
                                        </video>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Waktu Pelaporan</span>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    <?= date('d M Y, H:i', strtotime($row['created_at'])) ?> WIB
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Tanggapan / Komentar Feedback dari Admin -->
                    <?php $daftar_komentar = $komentar_map[$row['id_pelaporan']] ?? []; ?>
                    <div class="mt-8 pt-6 border-t border-slate-100">
                        <div class="flex items-center gap-2 mb-3">
                            <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center text-sm">
                                <i class="fa-regular fa-comment-dots"></i>
                            </div>
                            <h4 class="text-sm font-bold text-slate-800">Tanggapan Admin</h4>
                            <span class="text-[11px] font-semibold text-slate-400">(<?= count($daftar_komentar) ?>)</span>
                        </div>

                        <?php if (empty($daftar_komentar)): ?>
                            <p class="text-xs text-slate-400 italic bg-slate-50 rounded-xl p-4 border border-slate-100">
                                Belum ada tanggapan dari admin untuk aspirasi ini.
                            </p>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($daftar_komentar as $kom): ?>
                                    <div class="bg-indigo-50/60 border border-indigo-100 rounded-2xl p-4">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <span class="text-xs font-bold text-indigo-700">
                                                <i class="fa-solid fa-user-shield mr-1 text-[10px]"></i><?= clean($kom['admin_username']) ?>
                                            </span>
                                            <span class="text-[10px] text-slate-400"><?= date('d M Y, H:i', strtotime($kom['created_at'])) ?> WIB</span>
                                        </div>
                                        <p class="text-sm text-slate-700 whitespace-pre-line break-words"><?= clean($kom['komentar']) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Feedback / Rating Section (Sesuai Kolom feedback di Tabel aspirasi) -->
                    <div class="mt-8 pt-6 border-t border-slate-100">
                        <?php if ($status === 'Selesai'): ?>
                            
                            <?php if ($row['feedback'] > 0): ?>
                                <div class="bg-emerald-50 rounded-2xl p-5 border border-emerald-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-lg">
                                            <i class="fa-solid fa-star"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-bold text-emerald-900">Penilaian Kepuasan Tersimpan</h4>
                                            <p class="text-xs text-emerald-700">Terima kasih atas respon dan evaluasi Anda terhadap penanganan aspirasi ini.</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 text-amber-500 text-lg">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="<?= $i <= $row['feedback'] ? 'fa-solid' : 'fa-regular' ?> fa-star"></i>
                                        <?php endfor; ?>
                                        <span class="text-xs font-bold text-slate-600 ml-2">(<?= $row['feedback'] ?> / 5)</span>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="bg-indigo-50/70 rounded-2xl p-6 border border-indigo-100">
                                    <div class="max-w-md">
                                        <h4 class="text-sm font-bold text-slate-800">Beri Feedback / Nilai Kepuasan Penanganan</h4>
                                        <p class="text-xs text-slate-500 mt-1">Aspirasi Anda telah selesai ditangani. Seberapa puas Anda dengan hasil penanganannya?</p>
                                    </div>

                                    <form action="tracking.php" method="POST" class="mt-4 flex flex-wrap items-center gap-4">
                                        <input type="hidden" name="id_aspirasi" value="<?= $row['id_aspirasi'] ?>">
                                        
                                        <div class="flex items-center gap-2">
                                            <?php for ($star = 5; $star >= 1; $star--): ?>
                                                <label class="cursor-pointer">
                                                    <input type="radio" name="feedback" value="<?= $star ?>" required class="sr-only peer">
                                                    <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-600 peer-checked:bg-amber-500 peer-checked:text-white peer-checked:border-amber-500 hover:bg-slate-50 transition-all flex items-center gap-1">
                                                        <i class="fa-solid fa-star text-xs"></i> <?= $star ?> Bintang
                                                    </span>
                                                </label>
                                            <?php endfor; ?>
                                        </div>

                                        <button type="submit" name="submit_feedback"
                                            class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold text-xs shadow hover:bg-indigo-700 transition-all">
                                            Kirim Penilaian
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>

                        <?php else: ?>
                            <div class="text-center py-2 text-xs text-slate-400">
                                <i class="fa-solid fa-info-circle mr-1"></i>
                                Penilaian kepuasan (Feedback) akan aktif setelah status aspirasi diubah menjadi <strong>Selesai</strong> oleh tim admin sekolah.
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
