<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helper.php';

if (isLoggedIn()) {
    header('Location: ' . baseUrl('index.php'));
    exit;
}

$pdo = getDB();
$redirect = $_GET['redirect'] ?? baseUrl('create_report.php');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');
    $redirectPost = $_POST['redirect'] ?? baseUrl('create_report.php');

    if ($name === '' || $email === '' || $phone === '' || $password === '') {
        $error = 'Seluruh kolom wajib diisi untuk verifikasi identitas resmi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format alamat email yang Anda masukkan tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi minimal harus berjumlah 6 karakter demi keamanan akun.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi kata sandi tidak sesuai dengan kata sandi pertama.';
    } else {
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $checkStmt->execute(['email' => $email]);
        if ($checkStmt->fetch()) {
            $error = 'Alamat email ini sudah terdaftar dalam sistem. Silakan gunakan email lain atau masuk.';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $insertStmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (:name, :email, :phone, :password, 'citizen')");
            $insertStmt->execute([
                'name'     => $name,
                'email'    => $email,
                'phone'    => $phone,
                'password' => $hashed
            ]);

            $newUserId = $pdo->lastInsertId();

            $_SESSION['user_id']    = $newUserId;
            $_SESSION['user_name']  = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role']  = 'citizen';

            setFlash('success', 'Pendaftaran akun warga berhasil. Anda kini dapat mengajukan pengaduan resmi.');
            
            if (empty($redirectPost) || (strpos($redirectPost, 'http') === 0 && strpos($redirectPost, $_SERVER['HTTP_HOST']) === false)) {
                $redirectPost = baseUrl('create_report.php');
            }
            header('Location: ' . $redirectPost);
            exit;
        }
    }
}

$pageTitle = 'Pendaftaran Akun Warga';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-lg mx-auto px-4 py-12">
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-xs">
        
        <!-- Header Registrasi -->
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-primary-700 to-primary-500 text-white flex items-center justify-center mx-auto mb-3 shadow-md shadow-primary-500/20">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.375 12.375 0 014 19.235z" />
                </svg>
            </div>
            <h2 class="text-xl font-bold text-navy-900 tracking-tight">Pendaftaran Akun Pelapor Warga</h2>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                Registrasi diperlukan agar seluruh pengaduan yang diajukan memiliki penanggung jawab resmi guna menghindari laporan fiktif.
            </p>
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

        <!-- Form Registrasi -->
        <form method="POST" action="<?= baseUrl('register.php') ?>" class="space-y-4">
            <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

            <div>
                <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Lengkap (Sesuai Identitas)</label>
                <input type="text" id="name" name="name" required
                       value="<?= e($_POST['name'] ?? '') ?>"
                       placeholder="Contoh: Ahmad Fauzi"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email Aktif</label>
                    <input type="email" id="email" name="email" required
                           value="<?= e($_POST['email'] ?? '') ?>"
                           placeholder="nama@email.com"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nomor Telepon / WA</label>
                    <input type="text" id="phone" name="phone" required
                           value="<?= e($_POST['phone'] ?? '') ?>"
                           placeholder="081234567890"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kata Sandi</label>
                    <input type="password" id="password" name="password" required minlength="6"
                           placeholder="Minimal 6 karakter"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                </div>

                <div>
                    <label for="password_confirm" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Konfirmasi Sandi</label>
                    <input type="password" id="password_confirm" name="password_confirm" required minlength="6"
                           placeholder="Ulangi kata sandi"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                </div>
            </div>

            <div class="p-3 bg-blue-50/70 border border-blue-100 rounded-xl text-[11px] text-slate-600 leading-relaxed">
                <span class="font-bold text-primary-800">Jaminan Keamanan & Privasi:</span>
                Informasi identitas Anda dienkripsi dan dilindungi. Saat mengajukan laporan, Anda dapat memilih opsi pelaporan anonim agar nama Anda tidak ditampilkan ke publik.
            </div>

            <button type="submit" class="w-full py-3 px-4 bg-primary-600 hover:bg-primary-700 text-white font-bold text-sm rounded-xl shadow-md shadow-primary-500/20 transition-all mt-2">
                Daftar & Lanjutkan
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-600">
            Sudah memiliki akun terdaftar? 
            <a href="<?= baseUrl('login.php?redirect=' . urlencode($redirect)) ?>" class="font-bold text-primary-600 hover:underline">
                Masuk di Sini
            </a>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
