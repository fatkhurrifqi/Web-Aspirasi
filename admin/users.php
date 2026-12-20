<?php
$admin_title = "Kelola Admin & Pengguna";
require_once __DIR__ . '/header.php';

// Handle Tambah Admin Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($username) && !empty($password)) {
        if (strlen($username) < 3) {
            setFlash('error', "Username minimal 3 karakter.");
        } elseif (strlen($password) < 4) {
            setFlash('error', "Password minimal 4 karakter.");
        } else {
            // Cek apakah username sudah ada
            $stmtCek = $pdo->prepare("SELECT COUNT(*) FROM admin WHERE username = ?");
            $stmtCek->execute([$username]);
            if ($stmtCek->fetchColumn() > 0) {
                setFlash('error', "Username '$username' sudah terdaftar!");
            } else {
                try {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("INSERT INTO admin (username, password) VALUES (?, ?)");
                    $stmt->execute([$username, $hash]);
                    setFlash('success', "Akun admin baru '$username' berhasil ditambahkan.");
                } catch (PDOException $e) {
                    setFlash('error', "Gagal menambah admin: " . $e->getMessage());
                }
            }
        }
    } else {
        setFlash('error', "Semua kolom wajib diisi.");
    }
    header("Location: " . BASE_URL . "/admin/users.php");
    exit;
}

                // Handle Update Password Admin
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
                $username = clean($_POST['username'] ?? '');
                $new_pass = $_POST['new_password'] ?? '';

                if (!empty($username) && !empty($new_pass)) {
                try {
                $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE username = ?");
                $stmt->execute([$hashed, $username]);
                setFlash('success', "Password untuk admin '$username' berhasil diperbarui.");
                } catch (PDOException $e) {
                setFlash('error', "Gagal update password: " . $e->getMessage());
                }
                }
                header("Location: " . BASE_URL . "/admin/users.php");
                exit;
                }

                // Handle Delete Admin
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_admin'])) {
                $target_user = clean($_POST['target_username'] ?? '');

                if ($target_user === $_SESSION['admin_username']) {
                setFlash('error', "Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif!");
                } else {
                // Cek total admin agar tidak kosong
                $total_admin = $pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn();
                if ($total_admin <= 1) {
                setFlash('error', "Tidak dapat menghapus admin terakhir.");
                } else {
                $stmt = $pdo->prepare("DELETE FROM admin WHERE username = ?");
                $stmt->execute([$target_user]);
                setFlash('success', "Akun admin '$target_user' berhasil dihapus.");
                }
                }
                header("Location: " . BASE_URL . "/admin/users.php");
                exit;
                }

// Ambil seluruh user admin
$admins = $pdo->query("SELECT username FROM admin ORDER BY username ASC")->fetchAll();
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

    <!-- Form Tambah Admin -->
    <div class="lg:col-span-4">
        <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm sticky top-24">
            <h3 class="text-sm font-bold text-slate-900 mb-1">Tambah Admin Baru</h3>
            <p class="text-xs text-slate-400 mb-5">Daftarkan akun pengelola baru untuk sistem</p>

            <form action="users.php" method="POST" class="space-y-4">
                <div>
                    <label for="username" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Username Baru</label>
                    <input type="text" id="username" name="username" required placeholder="Contoh: guru_piket"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Minimal 4 karakter"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <button type="submit" name="add_admin"
                    class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-user-plus"></i>
                    Simpan Admin Baru
                </button>
            </form>
        </div>
    </div>

    <!-- Tabel Daftar Admin -->
    <div class="lg:col-span-8">
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-200/80 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Daftar Admin / Pengelola</h3>
                    <p class="text-xs text-slate-400">Total <?= count($admins) ?> akun admin terdaftar di tabel <code>admin</code></p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Username</th>
                            <th class="py-3 px-4">Status Akun</th>
                            <th class="py-3 px-4">Ganti Password</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($admins as $adm): ?>
                            <?php $is_self = ($adm['username'] === $_SESSION['admin_username']); ?>
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-xs">
                                            <i class="fa-solid fa-user-shield"></i>
                                        </div>
                                        <div>
                                            <span class="font-bold text-slate-800 block"><?= clean($adm['username']) ?></span>
                                            <?php if ($is_self): ?>
                                                <span class="text-[10px] text-emerald-600 font-semibold">(Anda Sedang Login)</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Aktif
                                    </span>
                                </td>

                                <td class="py-3.5 px-4">
                                    <form action="users.php" method="POST" class="flex items-center gap-2">
                                        <input type="hidden" name="username" value="<?= clean($adm['username']) ?>">
                                        <input type="password" name="new_password" placeholder="Password baru" required
                                            class="px-2.5 py-1 text-xs border border-slate-200 rounded-lg w-32 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                                        <button type="submit" name="update_password" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition-colors" title="Ubah Password">
                                            <i class="fa-solid fa-key mr-1"></i>Set
                                        </button>
                                    </form>
                                </td>

                                <td class="py-3.5 px-4 text-right">
                                    <?php if ($is_self): ?>
                                        <span class="text-[11px] text-slate-400 italic">Akun aktif</span>
                                    <?php else: ?>
                                        <form action="users.php" method="POST" onsubmit="return confirm('Hapus akun admin <?= clean($adm['username']) ?>?')" class="inline">
                                            <input type="hidden" name="username" value="<?= clean($adm['username']) ?>">
                                            <button type="submit" name="delete_admin" class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors inline-flex items-center justify-center" title="Hapus Admin">
                                                <i class="fa-regular fa-trash-can"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
