<?php
$admin_title = "Kategori Aspirasi";
require_once __DIR__ . '/header.php';

// Handle Add Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_kategori'])) {
    $ket_kategori = clean($_POST['ket_kategori'] ?? '');

    if (!empty($ket_kategori)) {
        $ket_kategori = mb_substr($ket_kategori, 0, 30);
        $stmt = $pdo->prepare("INSERT INTO kategori (ket_kategori) VALUES (?)");
        $stmt->execute([$ket_kategori]);
        setFlash('success', "Kategori '$ket_kategori' berhasil ditambahkan.");
    } else {
        setFlash('error', "Nama kategori tidak boleh kosong.");
    }
    header("Location: " . BASE_URL . "/admin/kategori.php");
    exit;
}

// Handle Update Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_kategori'])) {
    $id_kategori  = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT);
    $ket_kategori = clean($_POST['ket_kategori'] ?? '');

    if ($id_kategori && !empty($ket_kategori)) {
        $stmt = $pdo->prepare("UPDATE kategori SET ket_kategori = ? WHERE id_kategori = ?");
        $stmt->execute([$ket_kategori, $id_kategori]);
        setFlash('success', "Kategori berhasil diperbarui.");
    }
    header("Location: " . BASE_URL . "/admin/kategori.php");
    exit;
}

// Handle Delete Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_kategori'])) {
    $id_kategori = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT);
    if ($id_kategori) {
        try {
            $stmt = $pdo->prepare("DELETE FROM kategori WHERE id_kategori = ?");
            $stmt->execute([$id_kategori]);
            setFlash('success', "Kategori berhasil dihapus.");
        } catch (PDOException $e) {
            setFlash('error', "Gagal menghapus kategori: Mungkin masih digunakan pada data aspirasi.");
        }
    }
    header("Location: " . BASE_URL . "/admin/kategori.php");
    exit;
}

// Ambil list kategori dan hitung jumlah aspirasinya
$query_kat = "
    SELECT k.id_kategori, k.ket_kategori, COUNT(ia.id_pelaporan) as total_laporan
    FROM kategori k
    LEFT JOIN input_aspirasi ia ON k.id_kategori = ia.id_kategori
    GROUP BY k.id_kategori, k.ket_kategori
    ORDER BY k.id_kategori ASC
";
$kategori_list = $pdo->query($query_kat)->fetchAll();
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    
    <!-- Form Tambah Kategori -->
    <div class="lg:col-span-4">
        <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm sticky top-24">
            <h3 class="text-sm font-bold text-slate-900 mb-1">Tambah Kategori Baru</h3>
            <p class="text-xs text-slate-400 mb-5">Sesuai tabel <code>kategori</code>: ket_kategori (varchar 30)</p>

            <form action="kategori.php" method="POST" class="space-y-4">
                <div>
                    <label for="ket_kategori" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nama / Jenis Kategori</label>
                    <input type="text" id="ket_kategori" name="ket_kategori" required maxlength="30" placeholder="Contoh: Fasilitas Laboratorium"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span class="text-[10px] text-slate-400 mt-1 block">Maksimal 30 karakter</span>
                </div>

                <button type="submit" name="add_kategori"
                    class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-plus"></i>
                    Simpan Kategori
                </button>
            </form>
        </div>
    </div>

    <!-- Tabel Kategori -->
    <div class="lg:col-span-8">
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-200/80 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Daftar Kategori Aspirasi</h3>
                    <p class="text-xs text-slate-400">Total <?= count($kategori_list) ?> kategori aktif</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">ID</th>
                            <th class="py-3 px-4">Keterangan Kategori</th>
                            <th class="py-3 px-4 text-center">Jumlah Aspirasi Terkait</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($kategori_list)): ?>
                            <tr>
                                <td colspan="4" class="py-10 text-center text-slate-400">Belum ada kategori.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($kategori_list as $k): ?>
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-3.5 px-4 font-bold text-slate-400">
                                        #<?= $k['id_kategori'] ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <form action="kategori.php" method="POST" class="flex items-center gap-2">
                                            <input type="hidden" name="id_kategori" value="<?= $k['id_kategori'] ?>">
                                            <input type="text" name="ket_kategori" value="<?= clean($k['ket_kategori']) ?>" maxlength="30" required
                                                class="px-2.5 py-1 text-xs border border-slate-200 rounded-lg w-48 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                                            <button type="submit" name="update_kategori" class="text-indigo-600 hover:text-indigo-700 text-xs font-semibold" title="Simpan Nama">
                                                <i class="fa-solid fa-floppy-disk"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                            <?= $k['total_laporan'] ?> Laporan
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <form action="kategori.php" method="POST" onsubmit="return confirm('Hapus kategori ini?')" class="inline">
                                            <input type="hidden" name="id_kategori" value="<?= $k['id_kategori'] ?>">
                                            <button type="submit" name="delete_kategori" class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors inline-flex items-center justify-center" title="Hapus">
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
