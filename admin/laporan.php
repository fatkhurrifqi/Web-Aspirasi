<?php
require_once __DIR__ . '/auth.php';
$pdo = getDB();

$tgl_mulai = clean($_GET['tgl_mulai'] ?? date('Y-m-01'));
$tgl_selesai = clean($_GET['tgl_selesai'] ?? date('Y-m-d'));
$status = clean($_GET['status'] ?? '');
$id_kategori = filter_input(INPUT_GET, 'id_kategori', FILTER_VALIDATE_INT);

$sql = "
    SELECT 
        ia.id_pelaporan, ia.nis, ia.lokasi, ia.ket, ia.created_at,
        s.kelas,
        k.ket_kategori,
        a.status, a.feedback
    FROM input_aspirasi ia
    JOIN siswa s ON ia.nis = s.nis
    JOIN kategori k ON ia.id_kategori = k.id_kategori
    JOIN aspirasi a ON ia.id_pelaporan = a.id_aspirasi
    WHERE DATE(ia.created_at) BETWEEN ? AND ?
";
$params = [$tgl_mulai, $tgl_selesai];

if (!empty($status)) {
    $sql .= " AND a.status = ?";
    $params[] = $status;
}

if (!empty($id_kategori)) {
    $sql .= " AND ia.id_kategori = ?";
    $params[] = $id_kategori;
}

$sql .= " ORDER BY ia.id_pelaporan ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data_laporan = $stmt->fetchAll();

$kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY ket_kategori ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Laporan Pengaduan & Aspirasi Siswa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; color: black !important; padding: 0 !important; }
            .print-border { border: 1px solid #94a3b8 !important; }
            @page { margin: 1.5cm; }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen text-slate-800 p-4 sm:p-8">

    <!-- Top Action & Filter Bar (No Print) -->
    <div class="max-w-5xl mx-auto mb-6 no-print space-y-4">
        <div class="flex items-center justify-between">
            <a href="index.php" class="inline-flex items-center gap-2 text-xs font-bold text-slate-600 hover:text-indigo-600">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
            </a>
            <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow flex items-center gap-2">
                <i class="fa-solid fa-print"></i> Cetak Dokumen / Simpan PDF
            </button>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
            <form action="laporan.php" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end text-xs">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Dari Tanggal</label>
                    <input type="date" name="tgl_mulai" value="<?= $tgl_mulai ?>" class="w-full px-3 py-2 border rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Sampai Tanggal</label>
                    <input type="date" name="tgl_selesai" value="<?= $tgl_selesai ?>" class="w-full px-3 py-2 border rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 border rounded-xl bg-white">
                        <option value="">-- Semua Status --</option>
                        <option value="Menunggu" <?= $status === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                        <option value="Proses" <?= $status === 'Proses' ? 'selected' : '' ?>>Proses</option>
                        <option value="Selesai" <?= $status === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="w-full py-2.5 bg-slate-800 text-white font-bold rounded-xl hover:bg-slate-900">
                        <i class="fa-solid fa-filter mr-1"></i> Terapkan Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Printable Paper Area -->
    <div class="max-w-5xl mx-auto bg-white p-8 sm:p-12 rounded-2xl shadow-sm border border-slate-200 print-border">
        
        <!-- Header Kop Surat -->
        <div class="border-b-2 border-slate-800 pb-5 mb-6 text-center">
            <h1 class="text-xl font-black uppercase tracking-wider text-slate-900">Pemerintah Provinsi / Yayasan Pendidikan</h1>
            <h2 class="text-lg font-bold text-slate-800">LAYANAN PENGADUAN & ASPIRASI FASILITAS SISWA</h2>
            <p class="text-xs text-slate-500 mt-1">Laporan Resmi Rekapitulasi Penanganan Aspirasi dan Keluhan Lingkungan Sekolah</p>
            <div class="text-[11px] text-slate-400 mt-1">
                Periode: <strong><?= date('d/m/Y', strtotime($tgl_mulai)) ?></strong> s/d <strong><?= date('d/m/Y', strtotime($tgl_selesai)) ?></strong>
            </div>
        </div>

        <!-- Tabel Rekap Data -->
        <table class="w-full text-xs text-left border-collapse border border-slate-300 mb-8">
            <thead>
                <tr class="bg-slate-100 text-slate-800 font-bold uppercase tracking-wider border-b border-slate-300">
                    <th class="p-2 border border-slate-300 text-center w-12">No</th>
                    <th class="p-2 border border-slate-300">No. Lap</th>
                    <th class="p-2 border border-slate-300">Tanggal</th>
                    <th class="p-2 border border-slate-300">Siswa (Kelas)</th>
                    <th class="p-2 border border-slate-300">Kategori</th>
                    <th class="p-2 border border-slate-300">Lokasi</th>
                    <th class="p-2 border border-slate-300">Keterangan</th>
                    <th class="p-2 border border-slate-300 text-center">Status</th>
                    <th class="p-2 border border-slate-300 text-center">Feedback</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($data_laporan)): ?>
                    <tr>
                        <td colspan="9" class="p-6 text-center text-slate-400 italic">Tidak ada laporan pada periode ini.</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($data_laporan as $row): ?>
                        <tr class="border-b border-slate-200">
                            <td class="p-2 border border-slate-300 text-center"><?= $no++ ?></td>
                            <td class="p-2 border border-slate-300 font-bold">#ASP-<?= str_pad($row['id_pelaporan'], 4, '0', STR_PAD_LEFT) ?></td>
                            <td class="p-2 border border-slate-300"><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                            <td class="p-2 border border-slate-300"><?= clean($row['nis']) ?> (<?= clean($row['kelas']) ?>)</td>
                            <td class="p-2 border border-slate-300"><?= clean($row['ket_kategori']) ?></td>
                            <td class="p-2 border border-slate-300"><?= clean($row['lokasi']) ?></td>
                            <td class="p-2 border border-slate-300"><?= clean($row['ket']) ?></td>
                            <td class="p-2 border border-slate-300 text-center font-bold">
                                <?= $row['status'] ?>
                            </td>
                            <td class="p-2 border border-slate-300 text-center">
                                <?= $row['feedback'] > 0 ? $row['feedback'] . ' ★' : '-' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Summary & Tanda Tangan -->
        <div class="grid grid-cols-2 gap-8 text-xs pt-4">
            <div>
                <h4 class="font-bold text-slate-800 mb-2">Ringkasan Dokumen:</h4>
                <ul class="space-y-1 text-slate-600">
                    <li>Total Pengaduan: <strong><?= count($data_laporan) ?></strong></li>
                    <li>Dicetak Pada: <strong><?= date('d M Y, H:i') ?> WIB</strong></li>
                    <li>Operator Admin: <strong><?= clean($_SESSION['admin_username']) ?></strong></li>
                </ul>
            </div>

            <div class="text-center ml-auto w-64">
                <p class="text-slate-600 mb-16"><?= date('d F Y') ?><br>Penanggung Jawab Sarana & Prasarana</p>
                <p class="font-bold border-b border-slate-400 pb-1 text-slate-800"><?= strtoupper(clean($_SESSION['admin_username'])) ?></p>
                <p class="text-[11px] text-slate-500">NIP. ....................................</p>
            </div>
        </div>

    </div>

</body>
</html>
