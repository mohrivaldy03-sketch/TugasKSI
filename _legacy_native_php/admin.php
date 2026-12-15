<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helper.php';

// Khusus Administrator Tertinggi
requireRole(['admin']);

$pdo = getDB();
$currentUser = getCurrentUser();

$tab = $_GET['tab'] ?? 'users';
if (!in_array($tab, ['users', 'categories', 'reports', 'overview'], true)) {
    $tab = 'users';
}

// 1. Aksi Tambah Petugas Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_officer') {
    if (validateCsrf($_POST['csrf_token'] ?? '')) {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($name === '' || $email === '' || $phone === '' || strlen($password) < 6) {
            setFlash('error', 'Semua kolom wajib diisi dan kata sandi minimal 6 karakter.');
        } else {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $check->execute(['email' => $email]);
            if ($check->fetch()) {
                setFlash('error', 'Alamat email ini telah terdaftar dalam sistem.');
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (:name, :email, :phone, :pass, 'officer')");
                $stmt->execute(['name' => $name, 'email' => $email, 'phone' => $phone, 'pass' => $hash]);
                setFlash('success', "Akun Petugas Lapangan '{$name}' berhasil didaftarkan ke sistem.");
                header('Location: ' . baseUrl('admin.php?tab=users'));
                exit;
            }
        }
    }
}

// 2. Aksi Ganti Peran Pengguna (Role Switch)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_role') {
    if (validateCsrf($_POST['csrf_token'] ?? '')) {
        $targetUserId = (int)($_POST['user_id'] ?? 0);
        $newRole      = trim($_POST['new_role'] ?? '');
        $allowedRoles = ['citizen', 'officer', 'admin'];

        if ($targetUserId === (int)$currentUser['id']) {
            setFlash('error', 'Anda tidak dapat mengubah hak akses akun Anda sendiri demi keamanan.');
        } elseif (!in_array($newRole, $allowedRoles, true)) {
            setFlash('error', 'Peran akun tidak sah.');
        } else {
            $pdo->prepare("UPDATE users SET role = :role WHERE id = :id")->execute(['role' => $newRole, 'id' => $targetUserId]);
            setFlash('success', 'Peran pengguna berhasil diperbarui.');
            header('Location: ' . baseUrl('admin.php?tab=users'));
            exit;
        }
    }
}

// 3. Aksi Hapus Pengguna
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_user') {
    if (validateCsrf($_POST['csrf_token'] ?? '')) {
        $delId = (int)($_POST['user_id'] ?? 0);
        if ($delId === (int)$currentUser['id']) {
            setFlash('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        } else {
            $pdo->prepare("DELETE FROM users WHERE id = :id")->execute(['id' => $delId]);
            setFlash('info', 'Akun pengguna telah dihapus dari basis data.');
            header('Location: ' . baseUrl('admin.php?tab=users'));
            exit;
        }
    }
}

// 4. Aksi Tambah Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_category') {
    if (validateCsrf($_POST['csrf_token'] ?? '')) {
        $catName = trim($_POST['cat_name'] ?? '');
        $catDesc = trim($_POST['cat_desc'] ?? '');
        if ($catName !== '') {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $catName), '-'));
            $pdo->prepare("INSERT INTO categories (name, slug, description, color_code) VALUES (:name, :slug, :desc, 'slate')")
                ->execute(['name' => $catName, 'slug' => $slug, 'desc' => $catDesc]);
            setFlash('success', "Klasifikasi kategori baru '{$catName}' berhasil ditambahkan.");
            header('Location: ' . baseUrl('admin.php?tab=categories'));
            exit;
        }
    }
}

// 5. Aksi Hapus Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_category') {
    if (validateCsrf($_POST['csrf_token'] ?? '')) {
        $catId = (int)($_POST['cat_id'] ?? 0);
        $count = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE category_id = :cid");
        $count->execute(['cid' => $catId]);
        if ($count->fetchColumn() > 0) {
            setFlash('error', 'Kategori ini tidak dapat dihapus karena masih digunakan oleh beberapa berkas pengaduan.');
        } else {
            $pdo->prepare("DELETE FROM categories WHERE id = :id")->execute(['id' => $catId]);
            setFlash('success', 'Kategori berhasil dihapus.');
            header('Location: ' . baseUrl('admin.php?tab=categories'));
            exit;
        }
    }
}

// Ringkasan Keseluruhan
$overview = $pdo->query("SELECT 
    (SELECT COUNT(*) FROM users) AS total_users,
    (SELECT COUNT(*) FROM users WHERE role = 'citizen') AS total_citizens,
    (SELECT COUNT(*) FROM users WHERE role = 'officer') AS total_officers,
    (SELECT COUNT(*) FROM users WHERE role = 'admin') AS total_admins,
    (SELECT COUNT(*) FROM reports) AS total_reports,
    (SELECT COUNT(*) FROM reports WHERE status = 'resolved') AS total_resolved
")->fetch();

$pageTitle = 'Panel Administrator - Tata Kelola Sistem & Pengguna';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Top Header Admin -->
    <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
            <div class="flex items-center space-x-2 text-xs font-bold text-navy-900 uppercase tracking-wider mb-1">
                <span>Pusat Kendali Sistem</span>
                <span>•</span>
                <span>Role 3: Manajemen Pengguna & Tata Kelola</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">Panel Pengaturan Pengguna & Master Sistem</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Kelola hak akses pengguna, pendaftaran akun petugas pelaksana, serta master data kategori pengaduan lingkungan.
            </p>
        </div>

        <div class="flex items-center space-x-2">
            <span class="inline-flex items-center px-3.5 py-1.5 rounded-xl bg-navy-900 text-white text-xs font-bold shadow-xs">
                Otoritas: Administrator Sistem
            </span>
        </div>
    </div>

    <!-- Tab Navigasi Admin -->
    <div class="flex flex-wrap items-center gap-2 mb-8 border-b border-slate-200 pb-3 text-xs font-bold">
        <a href="<?= baseUrl('admin.php?tab=users') ?>" 
           class="px-4 py-2.5 rounded-xl transition-all inline-flex items-center space-x-2 <?= $tab === 'users' ? 'bg-primary-600 text-white shadow-md shadow-primary-500/20' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
            </svg>
            <span>Manajemen Pengguna & Petugas (<?= (int)$overview['total_users'] ?>)</span>
        </a>

        <a href="<?= baseUrl('admin.php?tab=categories') ?>" 
           class="px-4 py-2.5 rounded-xl transition-all inline-flex items-center space-x-2 <?= $tab === 'categories' ? 'bg-primary-600 text-white shadow-md shadow-primary-500/20' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
            </svg>
            <span>Master Kategori Masalah</span>
        </a>

        <a href="<?= baseUrl('admin.php?tab=reports') ?>" 
           class="px-4 py-2.5 rounded-xl transition-all inline-flex items-center space-x-2 <?= $tab === 'reports' ? 'bg-primary-600 text-white shadow-md shadow-primary-500/20' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
            </svg>
            <span>Audit Seluruh Laporan</span>
        </a>

        <a href="<?= baseUrl('admin.php?tab=overview') ?>" 
           class="px-4 py-2.5 rounded-xl transition-all inline-flex items-center space-x-2 <?= $tab === 'overview' ? 'bg-primary-600 text-white shadow-md shadow-primary-500/20' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
            </svg>
            <span>Ringkasan Statistik</span>
        </a>
    </div>

    <!-- ========================================== -->
    <!-- TAB 1: MANAJEMEN PENGGUNA & PETUGAS       -->
    <!-- ========================================== -->
    <?php if ($tab === 'users'): ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            
            <!-- Daftar Pengguna (8 Kolom) -->
            <div class="lg:col-span-8 space-y-6">
                
                <?php
                $userSearch = trim($_GET['uq'] ?? '');
                $roleFilter = trim($_GET['role'] ?? '');

                $uQuery = "SELECT u.*, (SELECT COUNT(*) FROM reports WHERE user_id = u.id) AS reports_count FROM users u WHERE 1=1";
                $uParams = [];
                if ($userSearch !== '') {
                    $uQuery .= " AND (u.name LIKE :s OR u.email LIKE :s OR u.phone LIKE :s)";
                    $uParams['s'] = "%{$userSearch}%";
                }
                if ($roleFilter !== '') {
                    $uQuery .= " AND u.role = :r";
                    $uParams['r'] = $roleFilter;
                }
                $uQuery .= " ORDER BY u.created_at DESC";
                $uStmt = $pdo->prepare($uQuery);
                $uStmt->execute($uParams);
                $allUsers = $uStmt->fetchAll();
                ?>

                <!-- Filter Toolbar User -->
                <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-xs">
                    <form method="GET" action="<?= baseUrl('admin.php') ?>" class="flex flex-col sm:flex-row gap-3 text-xs">
                        <input type="hidden" name="tab" value="users">
                        
                        <div class="flex-grow">
                            <input type="text" name="uq" value="<?= e($userSearch) ?>" placeholder="Cari nama pengguna, email, atau telepon..." 
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                        </div>

                        <select name="role" class="px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                            <option value="">Semua Peran</option>
                            <option value="citizen" <?= $roleFilter === 'citizen' ? 'selected' : '' ?>>Warga Pelapor</option>
                            <option value="officer" <?= $roleFilter === 'officer' ? 'selected' : '' ?>>Petugas Lapangan</option>
                            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrator</option>
                        </select>

                        <button type="submit" class="px-4 py-2 bg-navy-900 hover:bg-navy-950 text-white font-bold rounded-lg transition-colors">
                            Filter
                        </button>
                    </form>
                </div>

                <!-- Tabel Pengguna -->
                <div class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
                    <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-navy-900 uppercase tracking-wider">Daftar Akun Terdaftar (<?= count($allUsers) ?>)</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 text-slate-600 uppercase tracking-wider font-semibold border-b border-slate-200">
                                <tr>
                                    <th class="py-3 px-4">Nama & Email</th>
                                    <th class="py-3 px-4">Telepon</th>
                                    <th class="py-3 px-4">Peran (Role)</th>
                                    <th class="py-3 px-4">Laporan</th>
                                    <th class="py-3 px-4 text-right">Kelola Akses</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 text-slate-700">
                                <?php foreach ($allUsers as $u): ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="py-3.5 px-4">
                                            <div class="font-bold text-navy-900"><?= e($u['name']) ?></div>
                                            <div class="text-[11px] text-slate-500"><?= e($u['email']) ?></div>
                                        </td>
                                        <td class="py-3.5 px-4 font-mono text-slate-600">
                                            <?= e($u['phone']) ?>
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <?php if ($u['role'] === 'admin'): ?>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-navy-900 text-white uppercase tracking-wider">
                                                    Admin
                                                </span>
                                            <?php elseif ($u['role'] === 'officer'): ?>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-primary-800 border border-blue-200 uppercase tracking-wider">
                                                    Petugas
                                                </span>
                                            <?php else: ?>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 uppercase tracking-wider">
                                                    Warga
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3.5 px-4 font-bold text-navy-900">
                                            <?= (int)$u['reports_count'] ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                            <?php if ((int)$u['id'] !== (int)$currentUser['id']): ?>
                                                <!-- Form Ubah Role Cepat -->
                                                <form method="POST" action="<?= baseUrl('admin.php') ?>" class="inline-flex items-center space-x-1">
                                                    <input type="hidden" name="action" value="change_role">
                                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">

                                                    <select name="new_role" onchange="this.form.submit()" class="text-[11px] font-medium py-1 px-2 border border-slate-300 rounded-lg bg-white">
                                                        <option value="citizen" <?= $u['role'] === 'citizen' ? 'selected' : '' ?>>Ubah: Warga</option>
                                                        <option value="officer" <?= $u['role'] === 'officer' ? 'selected' : '' ?>>Ubah: Petugas</option>
                                                        <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Ubah: Admin</option>
                                                    </select>
                                                </form>

                                                <!-- Tombol Hapus -->
                                                <form method="POST" action="<?= baseUrl('admin.php') ?>" class="inline-block ml-1" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun ini?')">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                    <button type="submit" class="p-1 text-slate-400 hover:text-rose-600 transition-colors" title="Hapus Akun">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-[10px] text-slate-400 italic">Akun Anda Sendiri</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- Form Tambah Petugas Baru (4 Kolom) -->
            <div class="lg:col-span-4">
                <div class="bg-white border-2 border-primary-500/30 rounded-2xl p-6 shadow-sm sticky top-28">
                    
                    <div class="flex items-center space-x-2 mb-4 pb-3 border-b border-slate-100">
                        <div class="w-8 h-8 rounded-lg bg-primary-100 text-primary-700 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.375 12.375 0 014 19.235z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-navy-900 uppercase tracking-wider">Tambah Petugas Baru</h3>
                            <span class="text-[11px] text-slate-500">Mendaftarkan personel eksekusi lapangan</span>
                        </div>
                    </div>

                    <form method="POST" action="<?= baseUrl('admin.php') ?>" class="space-y-4 text-xs">
                        <input type="hidden" name="action" value="add_officer">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Petugas Resmi</label>
                            <input type="text" name="name" required placeholder="Contoh: Hendra Wijaya S.T." 
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Alamat Email Dinas/Kerja</label>
                            <input type="email" name="email" required placeholder="petugas2@lapor.go.id" 
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Nomor Telepon Operasional</label>
                            <input type="text" name="phone" required placeholder="081299887766" 
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Kata Sandi Awal</label>
                            <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter" 
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                        </div>

                        <div class="p-3 bg-blue-50/80 border border-blue-100 rounded-xl text-[11px] text-primary-900">
                            Akun ini akan langsung memiliki akses ke <strong>Ruang Kerja & Eksekusi Petugas</strong> untuk menangani laporan warga.
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-xl shadow-xs transition-colors">
                            + Daftarkan Petugas Lapangan
                        </button>
                    </form>

                </div>
            </div>

        </div>

    <!-- ========================================== -->
    <!-- TAB 2: MANAJEMEN MASTER KATEGORI          -->
    <!-- ========================================== -->
    <?php elseif ($tab === 'categories'): ?>
        
        <?php
        $cats = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM reports WHERE category_id = c.id) AS reports_count 
                             FROM categories c ORDER BY c.name ASC")->fetchAll();
        ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            
            <div class="lg:col-span-8">
                <div class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
                    <div class="p-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="text-xs font-bold text-navy-900 uppercase tracking-wider">Daftar Klasifikasi Masalah Lingkungan</h3>
                    </div>

                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-600 uppercase tracking-wider font-semibold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Nama Klasifikasi</th>
                                <th class="py-3 px-4">Ruang Lingkup Deskripsi</th>
                                <th class="py-3 px-4">Jumlah Laporan</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 text-slate-700">
                            <?php foreach ($cats as $c): ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="py-3.5 px-4 font-bold text-navy-900 whitespace-nowrap">
                                        <?= e($c['name']) ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-500">
                                        <?= e($c['description'] ?: '-') ?>
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-primary-700">
                                        <?= (int)$c['reports_count'] ?> berkas
                                    </td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <?php if ((int)$c['reports_count'] === 0): ?>
                                            <form method="POST" action="<?= baseUrl('admin.php') ?>" onsubmit="return confirm('Hapus kategori ini?')">
                                                <input type="hidden" name="action" value="delete_category">
                                                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                                <input type="hidden" name="cat_id" value="<?= $c['id'] ?>">
                                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-[10px] text-slate-400">Aktif Digunakan</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Form Tambah Kategori -->
            <div class="lg:col-span-4">
                <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                    <h3 class="text-sm font-bold text-navy-900 uppercase tracking-wider mb-2">Tambah Kategori Baru</h3>
                    <p class="text-xs text-slate-500 mb-4">Tambahkan opsi bidang masalah lingkungan baru ke dalam formulir pelaporan warga.</p>

                    <form method="POST" action="<?= baseUrl('admin.php') ?>" class="space-y-4 text-xs">
                        <input type="hidden" name="action" value="add_category">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Kategori</label>
                            <input type="text" name="cat_name" required placeholder="Contoh: Kebocoran Pipa Air Bersih"
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Deskripsi Ruang Lingkup</label>
                            <textarea name="cat_desc" rows="3" placeholder="Penjelasan singkat ruang lingkup permasalahan..."
                                      class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50"></textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-navy-900 hover:bg-navy-950 text-white font-bold rounded-xl transition-colors">
                            + Tambahkan Kategori
                        </button>
                    </form>
                </div>
            </div>

        </div>

    <!-- ========================================== -->
    <!-- TAB 3: AUDIT SELURUH LAPORAN              -->
    <!-- ========================================== -->
    <?php elseif ($tab === 'reports'): ?>
        
        <?php
        $rSearch = trim($_GET['rq'] ?? '');
        $rQuery = "SELECT r.*, c.name AS category_name, u.name AS user_name, u.phone AS user_phone
                   FROM reports r
                   JOIN categories c ON r.category_id = c.id
                   JOIN users u ON r.user_id = u.id
                   WHERE 1=1";
        $rParams = [];
        if ($rSearch !== '') {
            $rQuery .= " AND (r.title LIKE :s OR r.ticket_number LIKE :s OR r.address LIKE :s OR u.name LIKE :s)";
            $rParams['s'] = "%{$rSearch}%";
        }
        $rQuery .= " ORDER BY r.created_at DESC";
        $rStmt = $pdo->prepare($rQuery);
        $rStmt->execute($rParams);
        $allReports = $rStmt->fetchAll();
        ?>

        <div class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
            
            <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                <span class="font-bold text-navy-900 uppercase tracking-wider">Log Audit Pengaduan Masuk (<?= count($allReports) ?>)</span>
                
                <form method="GET" action="<?= baseUrl('admin.php') ?>" class="flex items-center space-x-2">
                    <input type="hidden" name="tab" value="reports">
                    <input type="text" name="rq" value="<?= e($rSearch) ?>" placeholder="Cari nomor tiket, judul, pelapor..."
                           class="px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none bg-white">
                    <button type="submit" class="px-3 py-1.5 bg-navy-900 text-white font-bold rounded-lg">Cari</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase tracking-wider font-semibold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Nomor Tiket</th>
                            <th class="py-3 px-4">Pelapor (Asli)</th>
                            <th class="py-3 px-4">Judul & Kategori</th>
                            <th class="py-3 px-4">Tanggal Masuk</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-slate-700">
                        <?php foreach ($allReports as $rep): ?>
                            <?php $meta = getStatusMeta($rep['status']); ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-3.5 px-4 font-mono font-bold text-navy-900">
                                    #<?= e($rep['ticket_number']) ?>
                                    <?php if ((int)$rep['is_anonymous'] === 1): ?>
                                        <span class="block text-[10px] text-primary-700 font-semibold">[Publik: Anonim]</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-navy-900"><?= e($rep['user_name']) ?></div>
                                    <div class="text-[11px] text-slate-500 font-mono"><?= e($rep['user_phone']) ?></div>
                                </td>
                                <td class="py-3.5 px-4 max-w-xs">
                                    <span class="block text-[10px] font-bold text-primary-600 uppercase"><?= e($rep['category_name']) ?></span>
                                    <span class="font-semibold text-navy-900 line-clamp-1"><?= e($rep['title']) ?></span>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500 whitespace-nowrap">
                                    <?= formatDateIndo($rep['created_at']) ?>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full border text-[11px] font-semibold <?= $meta['class'] ?>">
                                        <span class="w-1.5 h-1.5 rounded-full <?= $meta['dot'] ?>"></span>
                                        <span><?= $meta['label'] ?></span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <a href="<?= baseUrl('report_detail.php?ticket=' . urlencode($rep['ticket_number'])) ?>" class="font-bold text-primary-600 hover:underline">
                                        Buka Tiket &rarr;
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div>

    <!-- ========================================== -->
    <!-- TAB 4: RINGKASAN STATISTIK                -->
    <!-- ========================================== -->
    <?php elseif ($tab === 'overview'): ?>
        
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="p-5 bg-white border border-slate-200 rounded-2xl shadow-xs">
                <span class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Total Pengguna</span>
                <span class="mt-2 block text-3xl font-extrabold text-navy-900"><?= (int)$overview['total_users'] ?></span>
                <span class="text-xs text-slate-400">Termasuk warga & petugas</span>
            </div>

            <div class="p-5 bg-white border border-slate-200 rounded-2xl shadow-xs">
                <span class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Warga Terdaftar</span>
                <span class="mt-2 block text-3xl font-extrabold text-slate-700"><?= (int)$overview['total_citizens'] ?></span>
                <span class="text-xs text-slate-400">Role 1: Masyarakat</span>
            </div>

            <div class="p-5 bg-white border border-slate-200 rounded-2xl shadow-xs">
                <span class="block text-xs font-bold text-primary-600 uppercase tracking-wider">Petugas Lapangan</span>
                <span class="mt-2 block text-3xl font-extrabold text-primary-700"><?= (int)$overview['total_officers'] ?></span>
                <span class="text-xs text-slate-400">Role 2: Personel Eksekusi</span>
            </div>

            <div class="p-5 bg-white border border-slate-200 rounded-2xl shadow-xs">
                <span class="block text-xs font-bold text-emerald-600 uppercase tracking-wider">Laporan Diselesaikan</span>
                <span class="mt-2 block text-3xl font-extrabold text-emerald-700"><?= (int)$overview['total_resolved'] ?></span>
                <span class="text-xs text-slate-400">Dari <?= (int)$overview['total_reports'] ?> total pengaduan</span>
            </div>
        </div>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
