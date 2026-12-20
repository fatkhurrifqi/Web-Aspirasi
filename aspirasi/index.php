<?php
require_once __DIR__ . '/config/database.php';
$pdo = getDB();

// Handle Form Submission Aspirasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_aspirasi'])) {
    $nis         = filter_input(INPUT_POST, 'nis', FILTER_VALIDATE_INT);
    $kelas       = clean($_POST['kelas'] ?? '');
    $id_kategori = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT);
    $lokasi      = clean($_POST['lokasi'] ?? '');
    $ket         = clean($_POST['ket'] ?? '');

    // Batasi panjang karakter sesuai ERD (lokasi: varchar 50, ket: varchar 50)
    $lokasi = mb_substr($lokasi, 0, 50);
    $ket    = mb_substr($ket, 0, 50);

    if (!$nis || empty($kelas) || !$id_kategori || empty($lokasi) || empty($ket)) {
        setFlash('error', 'Semua kolom wajib diisi dengan benar!');
        header("Location: " . BASE_URL . "/index.php#form-aspirasi");
        exit;
    }

    // Handle Upload Foto Bukti (Opsional)
    $foto_name = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $file_tmp  = $_FILES['foto']['tmp_name'];
        $file_name = $_FILES['foto']['name'];
        $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed   = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($file_ext, $allowed)) {
            $new_name  = 'bukti_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
            $upload_to = __DIR__ . '/uploads/' . $new_name;
            if (move_uploaded_file($file_tmp, $upload_to)) {
                $foto_name = $new_name;
            }
        }
    }

    try {
        $pdo->beginTransaction();

        // 1. Simpan / Perbarui Data Siswa (Tabel Siswa: nis, kelas)
        $stmtSiswa = $pdo->prepare("INSERT INTO siswa (nis, kelas) VALUES (?, ?) ON DUPLICATE KEY UPDATE kelas = VALUES(kelas)");
        $stmtSiswa->execute([$nis, $kelas]);

        // 2. Simpan Data Input Aspirasi (Tabel Input Aspirasi)
        $stmtInput = $pdo->prepare("INSERT INTO input_aspirasi (nis, id_kategori, lokasi, ket, foto, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmtInput->execute([$nis, $id_kategori, $lokasi, $ket, $foto_name]);
        $id_pelaporan = $pdo->lastInsertId();

        // 3. Simpan Relasi Tabel Aspirasi (Status Awal: Menunggu, Feedback Awal: 0)
        $stmtAspirasi = $pdo->prepare("INSERT INTO aspirasi (id_aspirasi, status, id_kategori, feedback, updated_at) VALUES (?, 'Menunggu', ?, 0, NOW())");
        $stmtAspirasi->execute([$id_pelaporan, $id_kategori]);

        $pdo->commit();

        setFlash('success', "Aspirasi berhasil dikirim! Catat Kode Pelaporan Anda: #ASP-" . str_pad($id_pelaporan, 4, '0', STR_PAD_LEFT));
        header("Location: " . BASE_URL . "/tracking.php?id=" . $id_pelaporan);
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('error', "Terjadi kesalahan saat menyimpan data: " . $e->getMessage());
        header("Location: " . BASE_URL . "/index.php#form-aspirasi");
        exit;
    }
}

// Ambil Data Master Kategori
$kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY ket_kategori ASC")->fetchAll();

// Statistik
$total_aspirasi = $pdo->query("SELECT COUNT(*) FROM input_aspirasi")->fetchColumn();
$total_menunggu = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'Menunggu'")->fetchColumn();
$total_proses   = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'Proses'")->fetchColumn();
$total_selesai  = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'Selesai'")->fetchColumn();

// Ambil Aspirasi Terbaru
$query_recent = "
    SELECT 
        ia.id_pelaporan, ia.nis, ia.lokasi, ia.ket, ia.foto, ia.created_at,
        s.kelas,
        k.ket_kategori,
        a.status, a.feedback
    FROM input_aspirasi ia
    JOIN siswa s ON ia.nis = s.nis
    JOIN kategori k ON ia.id_kategori = k.id_kategori
    JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi
    ORDER BY ia.id_pelaporan DESC
    LIMIT 6
";
$recent_aspirasi = $pdo->query($query_recent)->fetchAll();

$page_title = "Portal Pengaduan & Aspirasi Siswa";
include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="relative overflow-hidden bg-gradient-to-b from-indigo-50/70 via-white to-slate-50 pt-12 pb-20 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-indigo-100/80 text-indigo-700 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-indigo-600 animate-pulse"></span>
                    Layanan Pengaduan & Fasilitas Sekolah
                </div>
                <h1 class="text-4xl sm:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Suarakan Aspirasimu untuk <span class="bg-gradient-to-r from-indigo-600 to-violet-600 bg-clip-text text-transparent">Sekolah Lebih Baik</span>
                </h1>
                <p class="text-base sm:text-lg text-slate-600 leading-relaxed">
                    Sampaikan keluhan, masukan mengenai sarana, prasarana, kebersihan, dan kenyamanan lingkungan belajar. Pantau progres tindak lanjutnya secara transparan.
                </p>
                <div class="flex flex-wrap gap-4 pt-2">
                    <a href="#form-aspirasi" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-indigo-600 text-white font-semibold text-sm shadow-lg shadow-indigo-200 hover:bg-indigo-700 hover:shadow-indigo-300 transition-all">
                        <i class="fa-solid fa-pen-to-square"></i>
                        Tulis Pengaduan Baru
                    </a>
                    <a href="tracking.php" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-sm hover:bg-slate-50 hover:border-slate-300 shadow-sm transition-all">
                        <i class="fa-solid fa-magnifying-glass text-indigo-600"></i>
                        Lacak Status Laporan
                    </a>
                </div>
            </div>

            <!-- Card Statistik Cepat -->
            <div class="lg:col-span-5">
                <div class="bg-white rounded-2xl p-6 shadow-xl shadow-slate-200/60 border border-slate-100 relative">
                    <h3 class="text-base font-bold text-slate-800 mb-4 flex items-center justify-between">
                        <span>Statistik Penanganan</span>
                        <span class="text-xs font-normal text-slate-400">Pembaruan Real-Time</span>
                    </h3>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-xs font-medium text-slate-500">Total Masuk</span>
                            <p class="text-2xl font-extrabold text-slate-800 mt-1"><?= number_format($total_aspirasi) ?></p>
                            <span class="text-[11px] text-slate-400">Seluruh Laporan</span>
                        </div>

                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-100">
                            <span class="text-xs font-medium text-amber-700">Menunggu</span>
                            <p class="text-2xl font-extrabold text-amber-600 mt-1"><?= number_format($total_menunggu) ?></p>
                            <span class="text-[11px] text-amber-600/70">Antrean Verifikasi</span>
                        </div>

                        <div class="p-4 rounded-xl bg-blue-50 border border-blue-100">
                            <span class="text-xs font-medium text-blue-700">Dalam Proses</span>
                            <p class="text-2xl font-extrabold text-blue-600 mt-1"><?= number_format($total_proses) ?></p>
                            <span class="text-[11px] text-blue-600/70">Sedang Ditangani</span>
                        </div>

                        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-100">
                            <span class="text-xs font-medium text-emerald-700">Selesai</span>
                            <p class="text-2xl font-extrabold text-emerald-600 mt-1"><?= number_format($total_selesai) ?></p>
                            <span class="text-[11px] text-emerald-600/70">Telah Diselesaikan</span>
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                        <span>Database: Sesuai ERD Gambar Kerja</span>
                        <span class="inline-flex items-center gap-1.5 text-emerald-600 font-semibold">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Sistem Siap
                        </span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Form Pengaduan Section -->
<section id="form-aspirasi" class="py-16 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-3xl p-6 sm:p-10 shadow-xl shadow-slate-200/50 border border-slate-200/80">
        
        <div class="text-center max-w-xl mx-auto mb-10">
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600 bg-indigo-50 px-3 py-1 rounded-full">Formulir Resmi</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-3">Formulir Input Aspirasi</h2>
            <p class="text-sm text-slate-500 mt-2">Isi data pengaduan Anda dengan lengkap. Sesuai perancangan tabel: Siswa, Kategori, Input Aspirasi, dan Aspirasi.</p>
        </div>

        <form action="index.php" method="POST" enctype="multipart/form-data" class="space-y-6">
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- NIS (Tabel Siswa: nis int(10)) -->
                <div>
                    <label for="nis" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Nomor Induk Siswa (NIS) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-id-card"></i>
                        </span>
                        <input type="number" id="nis" name="nis" required placeholder="Contoh: 1001"
                            class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 text-sm font-medium transition-all">
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">NIS Anda (maksimal 10 digit angka)</p>
                </div>

                <!-- Kelas (Tabel Siswa: kelas varchar(10)) -->
                <div>
                    <label for="kelas" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Kelas <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </span>
                        <input type="text" id="kelas" name="kelas" required maxlength="10" placeholder="Contoh: XII RPL 1"
                            class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 text-sm font-medium transition-all">
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">Tingkat kelas saat ini (maks 10 karakter)</p>
                </div>
            </div>

            <!-- Kategori Aspirasi (Tabel Kategori: id_kategori) -->
            <div>
                <label for="id_kategori" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Kategori Aspirasi <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-tags"></i>
                    </span>
                    <select id="id_kategori" name="id_kategori" required
                        class="w-full pl-10 pr-10 py-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 text-sm font-medium bg-white appearance-none transition-all">
                        <option value="">-- Pilih Kategori Permasalahan --</option>
                        <?php foreach ($kategori_list as $kat): ?>
                            <option value="<?= $kat['id_kategori'] ?>"><?= clean($kat['ket_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-chevron-down text-xs"></i>
                    </span>
                </div>
            </div>

            <!-- Lokasi (Tabel Input Aspirasi: lokasi varchar(50)) -->
            <div>
                <label for="lokasi" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Lokasi / Tempat Kejadian <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-location-dot"></i>
                    </span>
                    <input type="text" id="lokasi" name="lokasi" required maxlength="50" placeholder="Misal: Toilet Lantai 2, Ruang Lab RPL, Lapangan Basket"
                        class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 text-sm font-medium transition-all">
                </div>
                <div class="flex justify-between items-center mt-1 text-[11px] text-slate-400">
                    <span>Sebutkan lokasi secara spesifik</span>
                    <span>Maks. 50 Karakter</span>
                </div>
            </div>

            <!-- Keterangan Aspirasi (Tabel Input Aspirasi: ket varchar(50)) -->
            <div>
                <label for="ket" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Keterangan / Deskripsi Aspirasi <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <textarea id="ket" name="ket" required rows="3" maxlength="50" placeholder="Tuliskan keluhan atau saran secara ringkas dan jelas..."
                        class="w-full p-3.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600 text-sm font-medium transition-all"></textarea>
                </div>
                <div class="flex justify-between items-center mt-1 text-[11px] text-slate-400">
                    <span>Jelaskan inti pengaduan</span>
                    <span id="char-count">0 / 50 Karakter</span>
                </div>
            </div>

            <!-- Foto Bukti (Opsional) -->
            <div>
                <label for="foto" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Foto Bukti Pendukung <span class="text-slate-400 font-normal">(Opsional)</span>
                </label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp"
                    class="block w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-all border border-slate-200 rounded-xl p-1.5">
                <p class="text-[11px] text-slate-400 mt-1">Format didukung: JPG, PNG, WEBP (Maks 3MB)</p>
            </div>

            <div class="pt-4">
                <button type="submit" name="submit_aspirasi"
                    class="w-full py-3.5 px-6 rounded-xl bg-indigo-600 text-white font-bold text-sm shadow-md shadow-indigo-300 hover:bg-indigo-700 hover:shadow-lg transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-paper-plane"></i>
                    Kirim Aspirasi Sekarang
                </button>
            </div>

        </form>
    </div>
</section>

<!-- Aspirasi Terbaru Section -->
<section id="statistik" class="py-16 bg-slate-100/70 border-t border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Aspirasi Terkini</span>
                <h2 class="text-2xl font-extrabold text-slate-900 mt-1">Daftar Aspirasi Terbaru</h2>
                <p class="text-xs sm:text-sm text-slate-500">Transparansi tindak lanjut aspirasi siswa</p>
            </div>
            <a href="tracking.php" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1">
                Lacak Laporan Anda <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if (empty($recent_aspirasi)): ?>
                <div class="col-span-full bg-white rounded-2xl p-10 text-center border border-slate-200">
                    <i class="fa-regular fa-folder-open text-4xl text-slate-300 mb-3"></i>
                    <p class="text-slate-500 font-medium">Belum ada aspirasi yang dikirimkan.</p>
                </div>
            <?php else: ?>
                <?php foreach ($recent_aspirasi as $item): ?>
                    <?php
                    $status_color = 'bg-amber-100 text-amber-700 border-amber-200';
                    if ($item['status'] === 'Proses') {
                        $status_color = 'bg-blue-100 text-blue-700 border-blue-200';
                    } elseif ($item['status'] === 'Selesai') {
                        $status_color = 'bg-emerald-100 text-emerald-700 border-emerald-200';
                    }
                    ?>
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-bold border <?= $status_color ?>">
                                    <?= $item['status'] ?>
                                </span>
                                <span class="text-[11px] font-semibold text-slate-400">#ASP-<?= str_pad($item['id_pelaporan'], 4, '0', STR_PAD_LEFT) ?></span>
                            </div>

                            <span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] font-medium mb-2">
                                <i class="fa-solid fa-tag text-[9px] mr-1 text-slate-400"></i><?= clean($item['ket_kategori']) ?>
                            </span>

                            <p class="text-sm font-bold text-slate-800 line-clamp-2 mb-2">
                                <?= clean($item['ket']) ?>
                            </p>

                            <div class="flex items-center gap-1.5 text-xs text-slate-500 mb-3">
                                <i class="fa-solid fa-location-dot text-indigo-500"></i>
                                <span class="truncate"><?= clean($item['lokasi']) ?></span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                            <span>Oleh NIS: <?= substr($item['nis'], 0, 2) . '***' ?> (<?= clean($item['kelas']) ?>)</span>
                            <a href="tracking.php?id=<?= $item['id_pelaporan'] ?>" class="text-indigo-600 font-semibold hover:underline">
                                Cek Status
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</section>

<script>
    // Live Character Counter untuk Keterangan (Maks 50 Karakter)
    const ketInput = document.getElementById('ket');
    const charCount = document.getElementById('char-count');
    if (ketInput && charCount) {
        ketInput.addEventListener('input', function() {
            const current = this.value.length;
            charCount.textContent = current + ' / 50 Karakter';
            if (current >= 50) {
                charCount.classList.add('text-rose-500');
            } else {
                charCount.classList.remove('text-rose-500');
            }
        });
    }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
