<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helper.php';

// Jika sudah masuk, arahkan ke halaman utama atau dashboard sesuai role
if (isLoggedIn()) {
    $role = $_SESSION['user_role'] ?? 'citizen';
    if ($role === 'officer') {
        header('Location: ' . baseUrl('officer.php'));
    } elseif ($role === 'admin') {
        header('Location: ' . baseUrl('admin.php'));
    } else {
        header('Location: ' . baseUrl('index.php'));
    }
    exit;
}

$pdo = getDB();
$redirect = $_GET['redirect'] ?? baseUrl('index.php');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $redirectPost = $_POST['redirect'] ?? baseUrl('index.php');

    if ($email === '' || $password === '') {
        $error = 'Silakan isi alamat email dan kata sandi Anda.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role']  = $user['role'];

            setFlash('success', 'Selamat datang kembali, ' . $user['name'] . '. Anda telah berhasil masuk.');
            
            // Redirect sesuai peran jika redirect default
            if (empty($redirectPost) || $redirectPost === baseUrl('index.php')) {
                if ($user['role'] === 'officer') {
                    header('Location: ' . baseUrl('officer.php'));
                    exit;
                } elseif ($user['role'] === 'admin') {
                    header('Location: ' . baseUrl('admin.php'));
                    exit;
                }
            }

            if (empty($redirectPost) || (strpos($redirectPost, 'http') === 0 && strpos($redirectPost, $_SERVER['HTTP_HOST']) === false)) {
                $redirectPost = baseUrl('index.php');
            }
            header('Location: ' . $redirectPost);
            exit;
        } else {
            $error = 'Kombinasi alamat email atau kata sandi tidak cocok dengan data kami.';
        }
    }
}

$pageTitle = 'Masuk Portal Pengaduan Lingkungan';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-md mx-auto px-4 py-14">
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-sm">
        
        <!-- Header Form -->
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-primary-700 to-primary-500 text-white flex items-center justify-center mx-auto mb-3 shadow-md shadow-primary-500/20">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                </svg>
            </div>
            <h2 class="text-xl font-bold text-navy-900 tracking-tight">Masuk ke Portal Resmi</h2>
            <p class="text-xs text-slate-500 mt-1">Gunakan akun sesuai peran Anda (Warga, Petugas, atau Administrator)</p>
        </div>

        <!-- Alert Error -->
        <?php if (!empty($error)): ?>
            <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-xl flex items-center space-x-2">
                <svg class="w-4 h-4 flex-shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Form Login -->
        <form method="POST" action="<?= baseUrl('login.php') ?>" class="space-y-4">
            <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email Terdaftar</label>
                <input type="email" id="email" name="email" required autofocus
                       value="<?= e($_POST['email'] ?? '') ?>"
                       placeholder="nama@email.com"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Kata Sandi</label>
                </div>
                <input type="password" id="password" name="password" required
                       placeholder="••••••••"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
            </div>

            <button type="submit" class="w-full py-3 px-4 bg-primary-600 hover:bg-primary-700 text-white font-bold text-sm rounded-xl shadow-md shadow-primary-500/20 transition-all mt-2">
                Masuk Sekarang
            </button>
        </form>

        <!-- Informasi Registrasi -->
        <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-600">
            Belum memiliki akun warga? 
            <a href="<?= baseUrl('register.php?redirect=' . urlencode($redirect)) ?>" class="font-bold text-primary-600 hover:underline">
                Daftar Akun Warga
            </a>
        </div>

        <!-- Akun Demo Berdasarkan 3 Role Berbeda -->
        <div class="mt-6 p-4 bg-slate-50 border border-slate-200 rounded-2xl text-xs">
            <span class="block font-bold text-navy-900 mb-2 uppercase tracking-wider text-[11px]">Uji Coba 3 Peran Berbeda (Klik untuk Isi):</span>
            
            <div class="space-y-2">
                <!-- Role 1: Warga -->
                <button type="button" onclick="fillCreds('warga@gmail.com', 'wargapassword123')" class="w-full text-left p-2.5 rounded-xl bg-white hover:bg-blue-50/50 border border-slate-200 hover:border-primary-300 transition-all">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-navy-900">Role 1: Masyarakat / Warga</span>
                        <span class="text-[10px] bg-slate-100 text-slate-700 px-2 py-0.5 rounded-md font-semibold">Pelapor</span>
                    </div>
                    <span class="text-[11px] text-slate-500 block font-mono mt-0.5">warga@gmail.com</span>
                </button>

                <!-- Role 2: Petugas -->
                <button type="button" onclick="fillCreds('petugas@lapor.go.id', 'petugaspassword123')" class="w-full text-left p-2.5 rounded-xl bg-white hover:bg-blue-50/50 border border-slate-200 hover:border-primary-300 transition-all">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-primary-700">Role 2: Petugas Lapangan</span>
                        <span class="text-[10px] bg-blue-100 text-primary-800 px-2 py-0.5 rounded-md font-semibold">Eksekusi</span>
                    </div>
                    <span class="text-[11px] text-slate-500 block font-mono mt-0.5">petugas@lapor.go.id</span>
                </button>

                <!-- Role 3: Admin -->
                <button type="button" onclick="fillCreds('admin@lapor.go.id', 'adminpassword123')" class="w-full text-left p-2.5 rounded-xl bg-white hover:bg-blue-50/50 border border-slate-200 hover:border-primary-300 transition-all">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-navy-950">Role 3: Administrator</span>
                        <span class="text-[10px] bg-navy-900 text-white px-2 py-0.5 rounded-md font-semibold">Kelola User</span>
                    </div>
                    <span class="text-[11px] text-slate-500 block font-mono mt-0.5">admin@lapor.go.id</span>
                </button>
            </div>
        </div>

    </div>
</div>

<script>
function fillCreds(email, pass) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = pass;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
