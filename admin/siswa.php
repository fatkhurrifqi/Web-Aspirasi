<?php
$admin_title = "Data Siswa";
require_once __DIR__ . '/header.php';

// Handle Add Siswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_siswa'])) {
    $nis   = filter_input(INPUT_POST, 'nis', FILTER_VALIDATE_INT);
    $nama  = mb_substr(clean($_POST['nama'] ?? ''), 0, 100);
    $kelas = clean($_POST['kelas'] ?? '');

    if ($nis && !empty($kelas)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO siswa (nis, nama, kelas) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nama = VALUES(nama), kelas = VALUES(kelas)");
            $stmt->execute([$nis, $nama !== '' ? $nama : null, $kelas]);
            setFlash('success', "Data siswa dengan NIS $nis berhasil disimpan.");
        } catch (PDOException $e) {
            setFlash('error', "Gagal menambah siswa: " . $e->getMessage());
        }
    } else {
        setFlash('error', "NIS dan Kelas wajib diisi.");
    }
    header("Location: " . BASE_URL . "/admin/siswa.php");
    exit;
}

// Handle Update Siswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_siswa'])) {
    $nis   = filter_input(INPUT_POST, 'nis', FILTER_VALIDATE_INT);
    $nama  = mb_substr(clean($_POST['nama'] ?? ''), 0, 100);
    $kelas = clean($_POST['kelas'] ?? '');

    if ($nis && !empty($kelas)) {
        $stmt = $pdo->prepare("UPDATE siswa SET nama = ?, kelas = ? WHERE nis = ?");
        $stmt->execute([$nama !== '' ? $nama : null, $kelas, $nis]);
        setFlash('success', "Data siswa dengan NIS $nis berhasil diperbarui.");
    }
    header("Location: " . BASE_URL . "/admin/siswa.php");
    exit;
}

// Handle Delete Siswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_siswa'])) {
    $nis = filter_input(INPUT_POST, 'nis', FILTER_VALIDATE_INT);
    if ($nis) {
        try {
            $stmt = $pdo->prepare("DELETE FROM siswa WHERE nis = ?");
            $stmt->execute([$nis]);
            setFlash('success', "Data siswa NIS $nis berhasil dihapus.");
        } catch (PDOException $e) {
            setFlash('error', "Gagal menghapus siswa: " . $e->getMessage());
        }
    }
    header("Location: " . BASE_URL . "/admin/siswa.php");
    exit;
}

// Fitur Pencarian Siswa (NIS atau Kelas)
$search = clean($_GET['q'] ?? '');

$sql = "
    SELECT s.nis, s.nama, s.kelas, COUNT(ia.id_pelaporan) as total_laporan
    FROM siswa s
    LEFT JOIN input_aspirasi ia ON s.nis = ia.nis
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (s.nis LIKE ? OR s.nama LIKE ? OR s.kelas LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " GROUP BY s.nis, s.nama, s.kelas ORDER BY s.nis ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$siswa_list = $stmt->fetchAll();
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    
    <!-- Form Tambah Siswa -->
    <div class="lg:col-span-4">
        <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm sticky top-24">
            <h3 class="text-sm font-bold text-slate-900 mb-1">Tambah Data Siswa</h3>
            <p class="text-xs text-slate-400 mb-5">Tabel <code>siswa</code>: NIS, Nama & Kelas</p>

            <form action="siswa.php" method="POST" class="space-y-4">
                <div>
                    <label for="nis" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">NIS (Nomor Induk Siswa)</label>
                    <input type="number" id="nis" name="nis" required placeholder="Contoh: 1005"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span class="text-[10px] text-slate-400 mt-1 block">Maksimal 10 digit (Primary Key)</span>
                </div>

                <div>
                    <label for="nama" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nama Siswa</label>
                    <input type="text" id="nama" name="nama" maxlength="100" placeholder="Nama lengkap siswa"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span class="text-[10px] text-slate-400 mt-1 block">Ditampilkan di formulir siswa saat NIS diketik</span>
                </div>

                <div>
                    <label for="kelas" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Kelas</label>
                    <input type="text" id="kelas" name="kelas" required maxlength="10" placeholder="Contoh: XII RPL 2"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span class="text-[10px] text-slate-400 mt-1 block">Maksimal 10 karakter</span>
                </div>

                <button type="submit" name="add_siswa"
                    class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-plus"></i>
                    Simpan Siswa Baru
                </button>
            </form>
        </div>
    </div>

    <!-- Tabel Daftar Siswa -->
    <div class="lg:col-span-8">
        
        <!-- Search Box Siswa -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-sm mb-6">
            <form action="siswa.php" method="GET" class="flex gap-2">
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" name="q" value="<?= $search ?>" placeholder="Cari berdasarkan NIS, Nama, atau Kelas..."
                        class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl transition-all">
                    Cari
                </button>
                <?php if (!empty($search)): ?>
                    <a href="siswa.php" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs rounded-xl transition-all flex items-center">
                        Reset
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-200/80 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Daftar Siswa Terdaftar</h3>
                    <p class="text-xs text-slate-400">Total <?= count($siswa_list) ?> siswa ditemukan</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">NIS</th>
                            <th class="py-3 px-4">Nama & Kelas</th>
                            <th class="py-3 px-4 text-center">Jumlah Aspirasi</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($siswa_list)): ?>
                            <tr>
                                <td colspan="4" class="py-10 text-center text-slate-400">Tidak ada data siswa yang cocok dengan pencarian.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($siswa_list as $s): ?>
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-3.5 px-4 font-black text-slate-800">
                                        <?= clean($s['nis']) ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <form action="siswa.php" method="POST" class="flex items-center gap-2">
                                            <input type="hidden" name="nis" value="<?= $s['nis'] ?>">
                                            <input type="text" name="nama" value="<?= clean($s['nama'] ?? '') ?>" maxlength="100" placeholder="Nama siswa"
                                                class="px-2.5 py-1 text-xs border border-slate-200 rounded-lg w-40 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                                            <input type="text" name="kelas" value="<?= clean($s['kelas']) ?>" maxlength="10" required
                                                class="px-2.5 py-1 text-xs border border-slate-200 rounded-lg w-28 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                                            <button type="submit" name="update_siswa" class="text-indigo-600 hover:text-indigo-700 text-xs font-semibold" title="Simpan Perubahan">
                                                <i class="fa-solid fa-floppy-disk"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <a href="aspirasi.php?q=<?= $s['nis'] ?>" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition-colors" title="Lihat aspirasi siswa ini">
                                            <?= $s['total_laporan'] ?> Laporan <i class="fa-solid fa-arrow-right ml-1 text-[9px]"></i>
                                        </a>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <form action="siswa.php" method="POST" onsubmit="return confirm('Hapus siswa NIS <?= $s['nis'] ?>? Semua aspirasi siswa ini juga akan terhapus.')" class="inline">
                                            <input type="hidden" name="nis" value="<?= $s['nis'] ?>">
                                            <button type="submit" name="delete_siswa" class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors inline-flex items-center justify-center" title="Hapus">
                                                <i class="fa-regular fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
