<?php
$admin_title = "Kelola Aspirasi & Pengaduan";
require_once __DIR__ . '/header.php';

// Handle Tambah Aspirasi Baru Manual oleh Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_aspirasi'])) {
    $nis         = filter_input(INPUT_POST, 'nis', FILTER_VALIDATE_INT);
    $kelas       = clean($_POST['kelas'] ?? '');
    $id_kategori = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT);
    $lokasi      = clean($_POST['lokasi'] ?? '');
    $ket         = clean($_POST['ket'] ?? '');
    $status      = clean($_POST['status'] ?? 'Menunggu');
    $feedback    = filter_input(INPUT_POST, 'feedback', FILTER_VALIDATE_INT) ?? 0;

    $lokasi = mb_substr($lokasi, 0, 50);
    $ket    = mb_substr($ket, 0, 50);

    if ($nis && !empty($kelas) && $id_kategori && !empty($lokasi) && !empty($ket)) {
        try {
            $pdo->beginTransaction();

            // 1. Simpan/Update Siswa
            $stmtS = $pdo->prepare("INSERT INTO siswa (nis, kelas) VALUES (?, ?) ON DUPLICATE KEY UPDATE kelas = VALUES(kelas)");
            $stmtS->execute([$nis, $kelas]);

            // 2. Upload Foto Bukti (Opsional)
            $foto_name = null;
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $foto_name = 'bukti_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/../uploads/' . $foto_name);
                }
            }

            // 2b. Upload Video Bukti (Opsional)
            [$video_name, $video_error] = uploadVideo($_FILES['video'] ?? null);
            if ($video_error) {
                throw new Exception($video_error);
            }

            // 3. Simpan Input Aspirasi
            $stmtI = $pdo->prepare("INSERT INTO input_aspirasi (nis, id_kategori, lokasi, ket, foto, video, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmtI->execute([$nis, $id_kategori, $lokasi, $ket, $foto_name, $video_name]);
            $id_pelaporan = $pdo->lastInsertId();

            // 4. Simpan Aspirasi
            $stmtA = $pdo->prepare("INSERT INTO aspirasi (id_aspirasi, status, id_kategori, feedback, updated_at) VALUES (?, ?, ?, ?, NOW())");
            $stmtA->execute([$id_pelaporan, $status, $id_kategori, $feedback]);

            $pdo->commit();
            setFlash('success', "Aspirasi baru #ASP-" . str_pad($id_pelaporan, 4, '0', STR_PAD_LEFT) . " berhasil ditambahkan.");
        } catch (Exception $e) {
            $pdo->rollBack();
            setFlash('error', "Gagal menambah aspirasi: " . $e->getMessage());
        }
    } else {
        setFlash('error', "Semua kolom wajib diisi.");
    }
    header("Location: " . BASE_URL . "/admin/aspirasi.php");
    exit;
}

// Handle Update / Edit Aspirasi Lengkap
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_aspirasi'])) {
    $id_pelaporan = filter_input(INPUT_POST, 'id_pelaporan', FILTER_VALIDATE_INT);
    $nis          = filter_input(INPUT_POST, 'nis', FILTER_VALIDATE_INT);
    $kelas        = clean($_POST['kelas'] ?? '');
    $id_kategori  = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT);
    $lokasi       = clean($_POST['lokasi'] ?? '');
    $ket          = clean($_POST['ket'] ?? '');
    $status       = clean($_POST['status'] ?? 'Menunggu');
    $feedback     = filter_input(INPUT_POST, 'feedback', FILTER_VALIDATE_INT) ?? 0;

    $lokasi = mb_substr($lokasi, 0, 50);
    $ket    = mb_substr($ket, 0, 50);

    if ($id_pelaporan && $nis && !empty($kelas) && $id_kategori && !empty($lokasi) && !empty($ket)) {
        try {
            $pdo->beginTransaction();

            // Update siswa
            $stmtS = $pdo->prepare("INSERT INTO siswa (nis, kelas) VALUES (?, ?) ON DUPLICATE KEY UPDATE kelas = VALUES(kelas)");
            $stmtS->execute([$nis, $kelas]);

            // Cek file foto baru jika ada
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $foto_name = 'bukti_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/../uploads/' . $foto_name);
                    $stmtF = $pdo->prepare("UPDATE input_aspirasi SET foto = ? WHERE id_pelaporan = ?");
                    $stmtF->execute([$foto_name, $id_pelaporan]);
                }
            }

            // Ganti video jika ada file baru
            [$video_baru, $video_error] = uploadVideo($_FILES['video'] ?? null);
            if ($video_error) {
                throw new Exception($video_error);
            }
            if ($video_baru) {
                $stmtOld = $pdo->prepare("SELECT video FROM input_aspirasi WHERE id_pelaporan = ?");
                $stmtOld->execute([$id_pelaporan]);
                $video_lama = $stmtOld->fetchColumn();
                $stmtV = $pdo->prepare("UPDATE input_aspirasi SET video = ? WHERE id_pelaporan = ?");
                $stmtV->execute([$video_baru, $id_pelaporan]);
                hapusUpload($video_lama ?: null);
            }

            // Update input_aspirasi
            $stmtI = $pdo->prepare("UPDATE input_aspirasi SET nis = ?, id_kategori = ?, lokasi = ?, ket = ? WHERE id_pelaporan = ?");
            $stmtI->execute([$nis, $id_kategori, $lokasi, $ket, $id_pelaporan]);

            // Update aspirasi
            $stmtA = $pdo->prepare("UPDATE aspirasi SET status = ?, id_kategori = ?, feedback = ?, updated_at = NOW() WHERE id_aspirasi = ?");
            $stmtA->execute([$status, $id_kategori, $feedback, $id_pelaporan]);

            $pdo->commit();
            setFlash('success', "Data aspirasi #ASP-" . str_pad($id_pelaporan, 4, '0', STR_PAD_LEFT) . " berhasil diperbarui.");
        } catch (Exception $e) {
            $pdo->rollBack();
            setFlash('error', "Gagal update: " . $e->getMessage());
        }
    }
    header("Location: " . BASE_URL . "/admin/aspirasi.php");
    exit;
}

// Handle Quick Update Status & Feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status_feedback'])) {
    $id_aspirasi = filter_input(INPUT_POST, 'id_aspirasi', FILTER_VALIDATE_INT);
    $status      = clean($_POST['status'] ?? '');
    $feedback    = filter_input(INPUT_POST, 'feedback', FILTER_VALIDATE_INT) ?? 0;

    if ($id_aspirasi && in_array($status, ['Menunggu', 'Proses', 'Selesai'])) {
        $stmt = $pdo->prepare("UPDATE aspirasi SET status = ?, feedback = ?, updated_at = NOW() WHERE id_aspirasi = ?");
        $stmt->execute([$status, $feedback, $id_aspirasi]);
        setFlash('success', "Status & feedback aspirasi #ASP-" . str_pad($id_aspirasi, 4, '0', STR_PAD_LEFT) . " berhasil disimpan.");
    }
    header("Location: " . BASE_URL . "/admin/aspirasi.php");
    exit;
}

// Handle Hapus Aspirasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_aspirasi'])) {
    $id_pelaporan = filter_input(INPUT_POST, 'id_pelaporan', FILTER_VALIDATE_INT);
    if ($id_pelaporan) {
        $stmtFoto = $pdo->prepare("SELECT foto, video FROM input_aspirasi WHERE id_pelaporan = ?");
        $stmtFoto->execute([$id_pelaporan]);
        $berkas = $stmtFoto->fetch();
        if ($berkas) {
            hapusUpload($berkas['foto'] ?: null);
            hapusUpload($berkas['video'] ?: null);
        }

        $stmtDel = $pdo->prepare("DELETE FROM input_aspirasi WHERE id_pelaporan = ?");
        $stmtDel->execute([$id_pelaporan]);
        setFlash('success', "Aspirasi #ASP-" . str_pad($id_pelaporan, 4, '0', STR_PAD_LEFT) . " berhasil dihapus.");
    }
    header("Location: " . BASE_URL . "/admin/aspirasi.php");
    exit;
}

// Handle Tambah Komentar Feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_komentar'])) {
    $id_aspirasi = filter_input(INPUT_POST, 'id_aspirasi', FILTER_VALIDATE_INT);
    $komentar    = trim($_POST['komentar'] ?? '');
    $komentar    = mb_substr($komentar, 0, 500);

    if ($id_aspirasi && $komentar !== '') {
        $stmtC = $pdo->prepare("INSERT INTO komentar_feedback (id_aspirasi, admin_username, komentar) VALUES (?, ?, ?)");
        $stmtC->execute([$id_aspirasi, $_SESSION['admin_username'], $komentar]);
        setFlash('success', "Komentar feedback untuk aspirasi #ASP-" . str_pad($id_aspirasi, 4, '0', STR_PAD_LEFT) . " berhasil ditambahkan.");
    } else {
        setFlash('error', "Komentar tidak boleh kosong.");
    }
    header("Location: " . BASE_URL . "/admin/aspirasi.php");
    exit;
}

// Handle Hapus Komentar Feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_komentar'])) {
    $id_komentar = filter_input(INPUT_POST, 'id_komentar', FILTER_VALIDATE_INT);
    $id_aspirasi = filter_input(INPUT_POST, 'id_aspirasi', FILTER_VALIDATE_INT);
    if ($id_komentar) {
        $stmtD = $pdo->prepare("DELETE FROM komentar_feedback WHERE id_komentar = ?");
        $stmtD->execute([$id_komentar]);
        setFlash('success', "Komentar berhasil dihapus.");
    }
    header("Location: " . BASE_URL . "/admin/aspirasi.php?open_komentar=" . (int)$id_aspirasi);
    exit;
}

// Filter & Search
$filter_status   = clean($_GET['status'] ?? '');
$filter_kategori = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT);
$search          = clean($_GET['q'] ?? '');

$kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY ket_kategori ASC")->fetchAll();

$sql = "
    SELECT 
        ia.id_pelaporan, ia.nis, ia.lokasi, ia.ket, ia.foto, ia.video, ia.created_at,
        s.kelas,
        k.id_kategori, k.ket_kategori,
        a.id_aspirasi, a.status, a.feedback, a.updated_at
    FROM input_aspirasi ia
    JOIN siswa s ON ia.nis = s.nis
    JOIN kategori k ON ia.id_kategori = k.id_kategori
    JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi
    WHERE 1=1
";
$params = [];

if (!empty($filter_status) && in_array($filter_status, ['Menunggu', 'Proses', 'Selesai'])) {
    $sql .= " AND a.status = ?";
    $params[] = $filter_status;
}

if (!empty($filter_kategori)) {
    $sql .= " AND ia.id_kategori = ?";
    $params[] = $filter_kategori;
}

if (!empty($search)) {
    $sql .= " AND (ia.ket LIKE ? OR ia.lokasi LIKE ? OR ia.nis LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY ia.id_pelaporan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$aspirasi_list = $stmt->fetchAll();

// Ambil seluruh komentar feedback, dikelompokkan per aspirasi
$komentar_map = [];
if (!empty($aspirasi_list)) {
    $ids = array_column($aspirasi_list, 'id_pelaporan');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmtK = $pdo->prepare("SELECT id_komentar, id_aspirasi, admin_username, komentar, created_at FROM komentar_feedback WHERE id_aspirasi IN ($in) ORDER BY created_at ASC, id_komentar ASC");
    $stmtK->execute($ids);
    foreach ($stmtK->fetchAll() as $k) {
        $komentar_map[$k['id_aspirasi']][] = [
            'id'      => (int)$k['id_komentar'],
            'admin'   => $k['admin_username'],
            'komentar'=> $k['komentar'],
            'waktu'   => date('d/m/Y H:i', strtotime($k['created_at'])),
        ];
    }
}
$open_komentar = filter_input(INPUT_GET, 'open_komentar', FILTER_VALIDATE_INT) ?: 0;
?>

<!-- Header Actions -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-base font-bold text-slate-800">Manajemen Lengkap Aspirasi (CRUD)</h2>
        <p class="text-xs text-slate-400">Kelola status, feedback penilaian, tambah aspirasi baru, dan edit data</p>
    </div>
    <button onclick="document.getElementById('modal-tambah').classList.remove('hidden')"
        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md transition-all self-start sm:self-auto">
        <i class="fa-solid fa-plus"></i>
        Tambah Aspirasi Manual
    </button>
</div>

<!-- Filter Card -->
<div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm mb-6">
    <form action="aspirasi.php" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
        
        <div class="sm:col-span-4">
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Cari Keterangan / Lokasi / NIS</label>
            <input type="text" name="q" value="<?= $search ?>" placeholder="Kata kunci..."
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div class="sm:col-span-3">
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Filter Status</label>
            <select name="status" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">-- Semua Status --</option>
                <option value="Menunggu" <?= $filter_status === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                <option value="Proses" <?= $filter_status === 'Proses' ? 'selected' : '' ?>>Proses</option>
                <option value="Selesai" <?= $filter_status === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
            </select>
        </div>

        <div class="sm:col-span-3">
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Filter Kategori</label>
            <select name="kategori" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">-- Semua Kategori --</option>
                <?php foreach ($kategori_list as $kat): ?>
                    <option value="<?= $kat['id_kategori'] ?>" <?= $filter_kategori == $kat['id_kategori'] ? 'selected' : '' ?>><?= clean($kat['ket_kategori']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="sm:col-span-2 flex gap-2">
            <button type="submit" class="flex-1 py-2 px-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl transition-all">
                <i class="fa-solid fa-filter mr-1"></i>Filter
            </button>
            <a href="aspirasi.php" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs rounded-xl transition-all">
                Reset
            </a>
        </div>

    </form>
</div>

<!-- Table Aspirasi -->
<div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-200/80 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-900">Total <?= count($aspirasi_list) ?> Aspirasi Ditemukan</h3>
        <span class="text-xs text-slate-400">Database Tabel: input_aspirasi & aspirasi</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-200">
                <tr>
                    <th class="py-3 px-4">No. Pelaporan</th>
                    <th class="py-3 px-4">Siswa</th>
                    <th class="py-3 px-4">Kategori & Lokasi</th>
                    <th class="py-3 px-4">Keterangan Aspirasi</th>
                    <th class="py-3 px-4">Bukti Foto / Video</th>
                    <th class="py-3 px-4">Status & Feedback</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($aspirasi_list)): ?>
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">Tidak ada data aspirasi yang cocok.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($aspirasi_list as $row): ?>
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4">
                                <span class="font-extrabold text-slate-800">#ASP-<?= str_pad($row['id_pelaporan'], 4, '0', STR_PAD_LEFT) ?></span>
                                <span class="block text-[10px] text-slate-400"><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></span>
                            </td>

                            <td class="py-3.5 px-4">
                                <span class="font-bold text-slate-800"><?= clean($row['nis']) ?></span>
                                <span class="block text-[11px] text-slate-500 font-medium"><?= clean($row['kelas']) ?></span>
                            </td>

                            <td class="py-3.5 px-4">
                                <span class="inline-block px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold text-[10px] mb-1">
                                    <?= clean($row['ket_kategori']) ?>
                                </span>
                                <span class="block text-slate-600 font-medium text-[11px]">
                                    <i class="fa-solid fa-location-dot text-rose-500 mr-1 text-[10px]"></i><?= clean($row['lokasi']) ?>
                                </span>
                            </td>

                            <td class="py-3.5 px-4 max-w-xs">
                                <p class="text-slate-700 font-medium"><?= clean($row['ket']) ?></p>
                            </td>

                            <td class="py-3.5 px-4">
                                <?php if (!empty($row['foto'])): ?>
                                    <a href="../uploads/<?= clean($row['foto']) ?>" target="_blank" class="inline-block group">
                                        <img src="../uploads/<?= clean($row['foto']) ?>" alt="Bukti" class="w-12 h-12 object-cover rounded-lg border border-slate-200 group-hover:scale-105 transition-transform shadow-xs">
                                    </a>
                                <?php else: ?>
                                    <span class="text-[10px] text-slate-400 italic block">Tidak ada foto</span>
                                <?php endif; ?>

                                <?php if (!empty($row['video'])): ?>
                                    <button type="button"
                                        onclick="bukaModalVideo(<?= (int)$row['id_pelaporan'] ?>, <?= htmlspecialchars(json_encode($row['video']), ENT_QUOTES, 'UTF-8') ?>)"
                                        class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-violet-50 text-violet-700 border border-violet-200 hover:bg-violet-100 transition-colors">
                                        <i class="fa-solid fa-circle-play"></i> Putar Video
                                    </button>
                                <?php endif; ?>
                            </td>

                            <!-- Inline Status & Feedback Controls -->
                            <td class="py-3.5 px-4">
                                <form action="aspirasi.php" method="POST" class="space-y-1.5">
                                    <input type="hidden" name="id_aspirasi" value="<?= $row['id_aspirasi'] ?>">
                                    <input type="hidden" name="update_status_feedback" value="1">
                                    
                                    <div class="flex items-center gap-1.5">
                                        <select name="status"
                                            class="text-xs font-bold py-1 px-2 rounded-lg border cursor-pointer
                                                <?= $row['status'] === 'Menunggu' ? 'bg-amber-50 text-amber-700 border-amber-200' : 
                                                   ($row['status'] === 'Proses' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200') ?>">
                                            <option value="Menunggu" <?= $row['status'] === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                                            <option value="Proses" <?= $row['status'] === 'Proses' ? 'selected' : '' ?>>Proses</option>
                                            <option value="Selesai" <?= $row['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                        </select>

                                        <select name="feedback" title="Rating Feedback (0-5 Bintang)" class="text-xs font-semibold py-1 px-2 rounded-lg border border-slate-200 bg-white">
                                            <option value="0" <?= $row['feedback'] == 0 ? 'selected' : '' ?>>Rating 0</option>
                                            <option value="1" <?= $row['feedback'] == 1 ? 'selected' : '' ?>>⭐ 1</option>
                                            <option value="2" <?= $row['feedback'] == 2 ? 'selected' : '' ?>>⭐⭐ 2</option>
                                            <option value="3" <?= $row['feedback'] == 3 ? 'selected' : '' ?>>⭐⭐⭐ 3</option>
                                            <option value="4" <?= $row['feedback'] == 4 ? 'selected' : '' ?>>⭐⭐⭐⭐ 4</option>
                                            <option value="5" <?= $row['feedback'] == 5 ? 'selected' : '' ?>>⭐⭐⭐⭐⭐ 5</option>
                                        </select>

                                        <button type="submit" class="px-2 py-1 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-[10px] font-bold" title="Simpan Perubahan">
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                    </div>
                                </form>

                                <?php $jml_komentar = count($komentar_map[$row['id_pelaporan']] ?? []); ?>
                                <button type="button" onclick="bukaModalKomentar(<?= (int)$row['id_pelaporan'] ?>)"
                                    class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-colors
                                    <?= $jml_komentar > 0 ? 'bg-indigo-50 text-indigo-700 border-indigo-200 hover:bg-indigo-100' : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50' ?>">
                                    <i class="fa-regular fa-comment-dots"></i>
                                    Komentar Feedback (<?= $jml_komentar ?>)
                                </button>
                            </td>

                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- Edit Button (Buka Modal) -->
                                    <button type="button" onclick="bukaModalEdit(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>)"
                                        class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-100 transition-colors inline-flex items-center justify-center" title="Edit Lengkap">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>

                                    <!-- Delete Button -->
                                    <form action="aspirasi.php" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data pengaduan ini secara permanen?')">
                                        <input type="hidden" name="id_pelaporan" value="<?= $row['id_pelaporan'] ?>">
                                        <button type="submit" name="delete_aspirasi" class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors inline-flex items-center justify-center" title="Hapus Data">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ================= MODAL TAMBAH MANUAL ================= -->
<div id="modal-tambah" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-800">Tambah Aspirasi Baru (Manual)</h3>
            <button onclick="document.getElementById('modal-tambah').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="aspirasi.php" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">NIS Siswa</label>
                    <input type="number" name="nis" required placeholder="Contoh: 1001"
                        class="w-full px-3 py-2 border rounded-xl text-xs focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kelas</label>
                    <input type="text" name="kelas" required maxlength="10" placeholder="Contoh: XII RPL 1"
                        class="w-full px-3 py-2 border rounded-xl text-xs focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kategori</label>
                <select name="id_kategori" required class="w-full px-3 py-2 border rounded-xl text-xs bg-white focus:ring-2 focus:ring-indigo-500">
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($kategori_list as $kat): ?>
                        <option value="<?= $kat['id_kategori'] ?>"><?= clean($kat['ket_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi (Maks 50 Karakter)</label>
                <input type="text" name="lokasi" required maxlength="50" placeholder="Contoh: Lab Komputer 1"
                    class="w-full px-3 py-2 border rounded-xl text-xs focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan Aspirasi (Maks 50 Karakter)</label>
                <textarea name="ket" required rows="2" maxlength="50" placeholder="Deskripsi keluhan..."
                    class="w-full px-3 py-2 border rounded-xl text-xs focus:ring-2 focus:ring-indigo-500"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Awal</label>
                    <select name="status" class="w-full px-3 py-2 border rounded-xl text-xs bg-white">
                        <option value="Menunggu">Menunggu</option>
                        <option value="Proses">Proses</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Feedback Rating</label>
                    <select name="feedback" class="w-full px-3 py-2 border rounded-xl text-xs bg-white">
                        <option value="0">0 (Belum ada)</option>
                        <option value="1">1 Bintang</option>
                        <option value="2">2 Bintang</option>
                        <option value="3">3 Bintang</option>
                        <option value="4">4 Bintang</option>
                        <option value="5">5 Bintang</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Foto Bukti (Opsional)</label>
                <input type="file" name="foto" accept="image/*" class="w-full text-xs text-slate-500 border rounded-xl p-1.5">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Video Bukti (Opsional, MP4/WEBM/MOV, maks 30MB)</label>
                <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov" class="w-full text-xs text-slate-500 border rounded-xl p-1.5">
            </div>

            <div class="pt-2">
                <button type="submit" name="add_aspirasi"
                    class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow">
                    Simpan Aspirasi
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL EDIT LENGKAP ================= -->
<div id="modal-edit" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-800">Edit Data Aspirasi</h3>
            <button onclick="document.getElementById('modal-edit').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="aspirasi.php" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
            <input type="hidden" id="edit_id_pelaporan" name="id_pelaporan">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">NIS Siswa</label>
                    <input type="number" id="edit_nis" name="nis" required
                        class="w-full px-3 py-2 border rounded-xl text-xs focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kelas</label>
                    <input type="text" id="edit_kelas" name="kelas" required maxlength="10"
                        class="w-full px-3 py-2 border rounded-xl text-xs focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kategori</label>
                <select id="edit_id_kategori" name="id_kategori" required class="w-full px-3 py-2 border rounded-xl text-xs bg-white focus:ring-2 focus:ring-indigo-500">
                    <?php foreach ($kategori_list as $kat): ?>
                        <option value="<?= $kat['id_kategori'] ?>"><?= clean($kat['ket_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi</label>
                <input type="text" id="edit_lokasi" name="lokasi" required maxlength="50"
                    class="w-full px-3 py-2 border rounded-xl text-xs focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan (Maks 50 Karakter)</label>
                <textarea id="edit_ket" name="ket" required rows="2" maxlength="50"
                    class="w-full px-3 py-2 border rounded-xl text-xs focus:ring-2 focus:ring-indigo-500"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Aspirasi</label>
                    <select id="edit_status" name="status" class="w-full px-3 py-2 border rounded-xl text-xs bg-white">
                        <option value="Menunggu">Menunggu</option>
                        <option value="Proses">Proses</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Feedback Nilai (Rating)</label>
                    <select id="edit_feedback" name="feedback" class="w-full px-3 py-2 border rounded-xl text-xs bg-white">
                        <option value="0">0 (Belum ada)</option>
                        <option value="1">1 Bintang</option>
                        <option value="2">2 Bintang</option>
                        <option value="3">3 Bintang</option>
                        <option value="4">4 Bintang</option>
                        <option value="5">5 Bintang</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ganti Foto Bukti (Opsional)</label>
                <input type="file" name="foto" accept="image/*" class="w-full text-xs text-slate-500 border rounded-xl p-1.5">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ganti Video Bukti (Opsional, maks 30MB)</label>
                <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov" class="w-full text-xs text-slate-500 border rounded-xl p-1.5">
            </div>

            <div class="pt-2">
                <button type="submit" name="edit_aspirasi"
                    class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow">
                    Perbarui Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL VIDEO BUKTI ================= -->
<div id="modal-video" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-5 shadow-2xl">
        <div class="flex items-center justify-between pb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Video Bukti</h3>
                <p id="video_judul" class="text-[11px] text-slate-400"></p>
            </div>
            <button type="button" onclick="tutupModalVideo()" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <video id="video_player" controls preload="metadata" class="w-full max-h-[65vh] rounded-xl bg-black"></video>
        <div class="pt-3 flex justify-end">
            <a id="video_unduh" href="#" download
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs">
                <i class="fa-solid fa-download"></i> Unduh Video
            </a>
        </div>
    </div>
</div>

<!-- ================= MODAL KOMENTAR FEEDBACK ================= -->
<div id="modal-komentar" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl max-h-[90vh] flex flex-col">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Komentar Feedback</h3>
                <p id="komentar_judul" class="text-[11px] text-slate-400"></p>
            </div>
            <button type="button" onclick="tutupModalKomentar()" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div id="komentar_list" class="flex-1 overflow-y-auto py-4 space-y-3 min-h-[80px]"></div>

        <form action="aspirasi.php" method="POST" class="pt-4 border-t border-slate-100 space-y-3">
            <input type="hidden" id="komentar_id_aspirasi" name="id_aspirasi">
            <label class="block text-xs font-bold text-slate-700">Tulis Komentar Baru</label>
            <textarea name="komentar" required rows="3" maxlength="500" placeholder="Contoh: Kerusakan sudah diperbaiki oleh tim sarana pada hari Senin."
                class="w-full px-3 py-2 border rounded-xl text-xs focus:ring-2 focus:ring-indigo-500"></textarea>
            <button type="submit" name="add_komentar"
                class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow">
                <i class="fa-solid fa-paper-plane mr-1"></i>Kirim Komentar
            </button>
        </form>
    </div>
</div>

<script>
const KOMENTAR_MAP = <?= json_encode($komentar_map, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

function bukaModalVideo(id, file) {
    const url = '../uploads/' + file;
    const player = document.getElementById('video_player');
    document.getElementById('video_judul').textContent = '#ASP-' + String(id).padStart(4, '0');
    document.getElementById('video_unduh').href = url;
    player.src = url;
    player.load();
    document.getElementById('modal-video').classList.remove('hidden');
}

function tutupModalVideo() {
    const player = document.getElementById('video_player');
    player.pause();
    player.removeAttribute('src');
    player.load();
    document.getElementById('modal-video').classList.add('hidden');
}

function bukaModalKomentar(id) {
    document.getElementById('komentar_id_aspirasi').value = id;
    document.getElementById('komentar_judul').textContent = '#ASP-' + String(id).padStart(4, '0');

    const list = document.getElementById('komentar_list');
    list.innerHTML = '';
    const items = KOMENTAR_MAP[id] || [];

    if (items.length === 0) {
        const kosong = document.createElement('p');
        kosong.className = 'text-xs text-slate-400 italic text-center py-6';
        kosong.textContent = 'Belum ada komentar feedback.';
        list.appendChild(kosong);
    }

    items.forEach(k => {
        const box = document.createElement('div');
        box.className = 'bg-slate-50 border border-slate-200 rounded-2xl p-3.5';

        const head = document.createElement('div');
        head.className = 'flex items-center justify-between mb-1.5';

        const who = document.createElement('span');
        who.className = 'text-[11px] font-bold text-indigo-700';
        who.textContent = k.admin;

        const right = document.createElement('div');
        right.className = 'flex items-center gap-2';

        const time = document.createElement('span');
        time.className = 'text-[10px] text-slate-400';
        time.textContent = k.waktu;

        const del = document.createElement('form');
        del.method = 'POST';
        del.action = 'aspirasi.php';
        del.onsubmit = () => confirm('Hapus komentar ini?');
        del.innerHTML = '<input type="hidden" name="delete_komentar" value="1">';
        ['id_komentar', 'id_aspirasi'].forEach((n, i) => {
            const h = document.createElement('input');
            h.type = 'hidden'; h.name = n; h.value = i === 0 ? k.id : id;
            del.appendChild(h);
        });
        const btn = document.createElement('button');
        btn.type = 'submit';
        btn.className = 'text-slate-300 hover:text-rose-500 transition-colors';
        btn.title = 'Hapus komentar';
        btn.innerHTML = '<i class="fa-regular fa-trash-can text-[11px]"></i>';
        del.appendChild(btn);

        right.append(time, del);
        head.append(who, right);

        const body = document.createElement('p');
        body.className = 'text-xs text-slate-700 whitespace-pre-line break-words';
        body.textContent = k.komentar;

        box.append(head, body);
        list.appendChild(box);
    });

    document.getElementById('modal-komentar').classList.remove('hidden');
    list.scrollTop = list.scrollHeight;
}

function tutupModalKomentar() {
    document.getElementById('modal-komentar').classList.add('hidden');
}

<?php if ($open_komentar): ?>
bukaModalKomentar(<?= $open_komentar ?>);
<?php endif; ?>
</script>

<script>
function bukaModalEdit(data) {
    document.getElementById('edit_id_pelaporan').value = data.id_pelaporan;
    document.getElementById('edit_nis').value = data.nis;
    document.getElementById('edit_kelas').value = data.kelas;
    document.getElementById('edit_id_kategori').value = data.id_kategori;
    document.getElementById('edit_lokasi').value = data.lokasi;
    document.getElementById('edit_ket').value = data.ket;
    document.getElementById('edit_status').value = data.status;
    document.getElementById('edit_feedback').value = data.feedback;
    
    document.getElementById('modal-edit').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
