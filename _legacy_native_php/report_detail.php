<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helper.php';

$pdo = getDB();
$currentUser = getCurrentUser();

$ticket = trim($_GET['ticket'] ?? '');
if ($ticket === '') {
    header('Location: ' . baseUrl('index.php'));
    exit;
}

// Ambil data laporan lengkap
$stmt = $pdo->prepare("SELECT r.*, c.name AS category_name, c.slug AS category_slug, 
                             u.name AS user_name, u.email AS user_email, u.phone AS user_phone
                      FROM reports r
                      JOIN categories c ON r.category_id = c.id
                      JOIN users u ON r.user_id = u.id
                      WHERE r.ticket_number = :ticket
                      LIMIT 1");
$stmt->execute(['ticket' => $ticket]);
$report = $stmt->fetch();

if (!$report) {
    http_response_code(404);
    $pageTitle = 'Laporan Tidak Ditemukan';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="max-w-xl mx-auto px-4 py-20 text-center">
            <h1 class="text-2xl font-bold text-navy-900">Berkas Laporan Tidak Ditemukan</h1>
            <p class="text-xs text-slate-500 mt-2">Nomor tiket pengaduan yang Anda cari tidak terdaftar dalam sistem resmi kami.</p>
            <a href="' . baseUrl('index.php') . '" class="mt-4 inline-block px-4 py-2 text-xs font-bold text-white bg-primary-600 rounded-lg shadow-xs">Kembali ke Beranda</a>
          </div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Cek apakah user saat ini sudah mendukung laporan ini
$hasSupported = false;
if ($currentUser) {
    $supCheck = $pdo->prepare("SELECT id FROM report_supports WHERE report_id = :rid AND user_id = :uid LIMIT 1");
    $supCheck->execute(['rid' => $report['id'], 'uid' => $currentUser['id']]);
    $hasSupported = (bool)$supCheck->fetch();
}

// Proses Aksi Dukungan Warga (Upvote)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_support') {
    requireLogin();
    if (validateCsrf($_POST['csrf_token'] ?? '')) {
        if ($hasSupported) {
            $pdo->prepare("DELETE FROM report_supports WHERE report_id = :rid AND user_id = :uid")
                ->execute(['rid' => $report['id'], 'uid' => $currentUser['id']]);
            $pdo->prepare("UPDATE reports SET upvotes_count = GREATEST(upvotes_count - 1, 0) WHERE id = :rid")
                ->execute(['rid' => $report['id']]);
            setFlash('info', 'Dukungan Anda pada laporan ini telah ditarik.');
        } else {
            $pdo->prepare("INSERT IGNORE INTO report_supports (report_id, user_id) VALUES (:rid, :uid)")
                ->execute(['rid' => $report['id'], 'uid' => $currentUser['id']]);
            $pdo->prepare("UPDATE reports SET upvotes_count = upvotes_count + 1 WHERE id = :rid")
                ->execute(['rid' => $report['id']]);
            setFlash('success', 'Terima kasih. Dukungan Anda membantu meningkatkan prioritas penanganan masalah ini.');
        }
        header('Location: ' . baseUrl('report_detail.php?ticket=' . urlencode($ticket)));
        exit;
    }
}

// Proses Pembaharuan Status oleh Petugas / Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    requireRole(['admin', 'officer']);
    
    if (validateCsrf($_POST['csrf_token'] ?? '')) {
        $newStatus = trim($_POST['status'] ?? '');
        $notes     = trim($_POST['notes'] ?? '');
        $allowedStatus = ['pending', 'in_progress', 'resolved', 'rejected'];

        if (!in_array($newStatus, $allowedStatus, true) || $notes === '') {
            setFlash('error', 'Silakan pilih status yang valid dan sertakan catatan resmi penjelasan.');
        } else {
            $proofUrl = null;
            if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
                $ext = pathinfo($_FILES['proof_image']['name'], PATHINFO_EXTENSION);
                $newName = 'bukti_selesai_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . strtolower($ext);
                $dir = __DIR__ . '/uploads/reports';
                if (!is_dir($dir)) mkdir($dir, 0777, true);
                if (move_uploaded_file($_FILES['proof_image']['tmp_name'], $dir . '/' . $newName)) {
                    $proofUrl = 'uploads/reports/' . $newName;
                }
            }

            $updateStmt = $pdo->prepare("UPDATE reports SET status = :status WHERE id = :id");
            $updateStmt->execute(['status' => $newStatus, 'id' => $report['id']]);

            $tlStmt = $pdo->prepare("INSERT INTO report_timeline (report_id, officer_id, status, notes, proof_image, created_at)
                                     VALUES (:report_id, :officer_id, :status, :notes, :proof_image, NOW())");
            $tlStmt->execute([
                'report_id'   => $report['id'],
                'officer_id'  => $currentUser['id'],
                'status'      => $newStatus,
                'notes'       => $notes,
                'proof_image' => $proofUrl
            ]);

            setFlash('success', 'Status penanganan pengaduan resmi berhasil diperbarui.');
            header('Location: ' . baseUrl('report_detail.php?ticket=' . urlencode($ticket)));
            exit;
        }
    }
}

// Ambil Garis Waktu Riwayat (Timeline)
$timelineStmt = $pdo->prepare("SELECT tl.*, u.name AS officer_name, u.role AS officer_role
                              FROM report_timeline tl
                              JOIN users u ON tl.officer_id = u.id
                              WHERE tl.report_id = :rid
                              ORDER BY tl.created_at ASC");
$timelineStmt->execute(['rid' => $report['id']]);
$timeline = $timelineStmt->fetchAll();

$statusMeta = getStatusMeta($report['status']);

// Logika nama pelapor
$isOfficerOrAdmin = $currentUser && in_array($currentUser['role'], ['admin', 'officer'], true);

if ((int)$report['is_anonymous'] === 1) {
    $reporterDisplay = 'Warga Terverifikasi (Identitas Dilindungi)';
} else {
    $reporterDisplay = $report['user_name'];
}

$pageTitle = 'Tiket #' . $report['ticket_number'] . ' - ' . $report['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-6xl mx-auto px-4 py-10">
    
    <!-- Top Action Breadcrumbs -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 pb-4">
        <div class="flex items-center space-x-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">
            <a href="<?= baseUrl('index.php') ?>" class="hover:text-primary-600">Beranda</a>
            <span>/</span>
            <span>Berkas Pengaduan</span>
            <span>/</span>
            <span class="text-navy-900 font-mono font-bold">#<?= e($report['ticket_number']) ?></span>
        </div>
        <div class="flex items-center space-x-2">
            <button type="button" onclick="window.print()" class="px-3.5 py-2 text-xs font-semibold text-slate-700 hover:text-navy-900 bg-white border border-slate-200 rounded-xl shadow-xs hover:bg-slate-50 transition-colors inline-flex items-center space-x-1.5">
                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24-1.03-.32-2.12-.32-3.229 0-3.314 2.015-6 4.5-6s4.5 2.686 4.5 6c0 1.109-.08 2.199-.32 3.229M12 17.25v4.5m-3-4.5h6m-8.25-9h10.5" />
                </svg>
                <span>Cetak Lembar Laporan</span>
            </button>
            <a href="<?= baseUrl('index.php') ?>" class="px-3.5 py-2 text-xs font-semibold text-slate-700 hover:text-navy-900 bg-white border border-slate-200 rounded-xl shadow-xs hover:bg-slate-50 transition-colors">
                ← Kembali
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Kolom Kiri: Detail Laporan Utama (8 Kolom) -->
        <div class="lg:col-span-8 space-y-6">
            
            <div class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-xs">
                
                <!-- Status & Tiket Header -->
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <span class="text-xs font-mono font-bold text-primary-700 bg-primary-50 px-3 py-1 rounded-lg">
                        NOMOR REGISTER: #<?= e($report['ticket_number']) ?>
                    </span>
                    <span class="inline-flex items-center space-x-1.5 text-xs font-semibold px-3 py-1 rounded-full border <?= $statusMeta['class'] ?>">
                        <span class="w-2 h-2 rounded-full <?= $statusMeta['dot'] ?>"></span>
                        <span><?= $statusMeta['label'] ?></span>
                    </span>
                </div>

                <!-- Klasifikasi -->
                <div class="mb-2">
                    <span class="text-xs font-bold text-primary-600 uppercase tracking-wider">
                        <?= e($report['category_name']) ?>
                    </span>
                </div>

                <!-- Judul Utama -->
                <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight leading-snug">
                    <?= e($report['title']) ?>
                </h1>

                <!-- Meta Tanggal & Lokasi Singkat -->
                <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-slate-600">
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Diajukan: <strong><?= formatDateIndo($report['created_at']) ?></strong></span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                        </svg>
                        <span class="truncate"><?= e($report['address']) ?></span>
                    </div>
                </div>

                <!-- Foto Bukti Kondisi Lapangan -->
                <?php if (!empty($report['image_url']) && file_exists(__DIR__ . '/' . $report['image_url'])): ?>
                    <div class="mt-6">
                        <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Dokumentasi Bukti Lapangan:</span>
                        <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                            <img src="<?= baseUrl($report['image_url']) ?>" alt="Bukti Foto" class="w-full max-h-96 object-contain">
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Uraian Kronologi Lengkap -->
                <div class="mt-6">
                    <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Uraian & Kronologi Permasalahan:</span>
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 leading-relaxed whitespace-pre-line">
                        <?= e($report['description']) ?>
                    </div>
                </div>

                <!-- Titik Lokasi Peta Interaktif -->
                <?php if (!empty($report['latitude']) && !empty($report['longitude'])): ?>
                    <div class="mt-6">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Peta Titik Koordinat Pengaduan:</span>
                            <span class="text-[11px] font-mono text-slate-500">Lat: <?= $report['latitude'] ?>, Lng: <?= $report['longitude'] ?></span>
                        </div>
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <div id="detail-map" class="w-full h-56 bg-slate-100"></div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Bagian Dukungan Warga (Upvote) -->
                <div class="mt-8 pt-6 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <span class="block text-xs font-bold text-navy-900 uppercase tracking-wider">Tingkat Urgensi Publik</span>
                        <span class="text-xs text-slate-500">Laporan didukung oleh <strong><?= (int)$report['upvotes_count'] ?></strong> warga sekitar</span>
                    </div>

                    <form method="POST" action="<?= baseUrl('report_detail.php?ticket=' . urlencode($report['ticket_number'])) ?>">
                        <input type="hidden" name="action" value="toggle_support">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        
                        <?php if ($currentUser): ?>
                            <button type="submit" class="inline-flex items-center space-x-2 text-xs font-bold px-4 py-2.5 rounded-xl border transition-all <?= $hasSupported ? 'bg-primary-600 text-white border-primary-700 shadow-xs' : 'bg-white text-navy-900 border-slate-300 hover:bg-slate-50' ?>">
                                <svg class="w-4 h-4 <?= $hasSupported ? 'text-white' : 'text-slate-500' ?>" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                                </svg>
                                <span><?= $hasSupported ? 'Batalkan Dukungan Saya' : 'Dukung Penanganan Laporan Ini' ?></span>
                            </button>
                        <?php else: ?>
                            <a href="<?= baseUrl('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'])) ?>" class="inline-flex items-center space-x-2 text-xs font-bold px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition-colors">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                                </svg>
                                <span>Masuk untuk Mendukung Laporan</span>
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

            </div>

            <!-- Panel Tindak Lanjut Khusus Petugas / Administrator -->
            <?php if ($isOfficerOrAdmin): ?>
                <div class="bg-white border-2 border-primary-500/30 rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center space-x-2 mb-4">
                        <span class="w-2.5 h-2.5 rounded-full bg-primary-600 animate-pulse"></span>
                        <h3 class="text-sm font-bold text-navy-900 uppercase tracking-wider">Aksi Tindak Lanjut Petugas Lapangan</h3>
                    </div>

                    <form method="POST" action="<?= baseUrl('report_detail.php?ticket=' . urlencode($report['ticket_number'])) ?>" enctype="multipart/form-data" class="space-y-4">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Perbarui Status Penanganan <span class="text-rose-600">*</span>
                                </label>
                                <select name="status" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                                    <option value="pending" <?= $report['status'] === 'pending' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                                    <option value="in_progress" <?= $report['status'] === 'in_progress' ? 'selected' : '' ?>>Sedang Ditindaklanjuti</option>
                                    <option value="resolved" <?= $report['status'] === 'resolved' ? 'selected' : '' ?>>Selesai Ditangani</option>
                                    <option value="rejected" <?= $report['status'] === 'rejected' ? 'selected' : '' ?>>Laporan Ditolak</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Unggah Foto Hasil Tindak Lanjut (Opsional)
                                </label>
                                <input type="file" name="proof_image" accept="image/*" class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-primary-700 hover:file:bg-blue-100">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Catatan Resmi Petugas Penanggung Jawab <span class="text-rose-600">*</span>
                            </label>
                            <textarea name="notes" rows="3" required placeholder="Tuliskan tindakan teknis yang telah diambil atau alasan perubahan status laporan..."
                                      class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50"></textarea>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                                Simpan Pembaharuan Status Resmi
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

        </div>

        <!-- Kolom Kanan: Garis Waktu & Info Pelapor (4 Kolom) -->
        <div class="lg:col-span-4 space-y-6">
            
            <!-- Box Informasi Pelapor -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs">
                <h3 class="text-xs font-bold text-navy-900 uppercase tracking-wider mb-3">Informasi Pelapor</h3>
                <div class="space-y-2 text-xs">
                    <div>
                        <span class="block text-slate-400 text-[11px]">Nama Pelapor:</span>
                        <span class="font-bold text-navy-900"><?= e($reporterDisplay) ?></span>
                    </div>

                    <?php if ((int)$report['is_anonymous'] === 1): ?>
                        <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[11px] text-slate-500">
                            Pelapor memilih opsi privasi disamarkan di hadapan publik luas.
                        </div>
                    <?php endif; ?>

                    <?php if ($isOfficerOrAdmin): ?>
                        <!-- Log Internal Verifikator Khusus Petugas/Admin (Role 2 & 3) -->
                        <div class="mt-3 pt-3 border-t border-slate-200 bg-blue-50/60 p-3 rounded-xl text-[11px]">
                            <span class="block font-bold text-primary-700 mb-1 uppercase tracking-wider">Akses Khusus Verifikator Petugas:</span>
                            <div class="text-slate-700">Nama Asli: <strong><?= e($report['user_name']) ?></strong></div>
                            <div class="text-slate-700">Email: <?= e($report['user_email']) ?></div>
                            <div class="text-slate-700">Telepon: <?= e($report['user_phone']) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Garis Waktu Penanganan (Audit Timeline) -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs">
                <h3 class="text-xs font-bold text-navy-900 uppercase tracking-wider mb-4">Garis Waktu Penanganan Resmi</h3>
                
                <?php if (empty($timeline)): ?>
                    <p class="text-xs text-slate-500">Belum ada riwayat catatan tindak lanjut.</p>
                <?php else: ?>
                    <div class="relative border-l-2 border-primary-200 ml-3 space-y-6">
                        <?php foreach ($timeline as $step): ?>
                            <?php $sMeta = getStatusMeta($step['status']); ?>
                            <div class="relative pl-6">
                                <!-- Marker Dot -->
                                <span class="absolute -left-[9px] top-1 w-4 h-4 rounded-full border-2 border-white bg-primary-600"></span>

                                <!-- Waktu & Status Badge -->
                                <div class="flex items-center space-x-2 mb-1">
                                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md border <?= $sMeta['class'] ?>">
                                        <?= $sMeta['label'] ?>
                                    </span>
                                </div>

                                <div class="text-[11px] text-slate-400 mb-1.5">
                                    <?= formatDateIndo($step['created_at']) ?>
                                </div>

                                <!-- Catatan Petugas -->
                                <p class="text-xs text-slate-700 bg-slate-50 p-2.5 rounded-xl border border-slate-200 leading-relaxed">
                                    <?= e($step['notes']) ?>
                                </p>

                                <!-- Bukti Selesai Foto jika ada -->
                                <?php if (!empty($step['proof_image']) && file_exists(__DIR__ . '/' . $step['proof_image'])): ?>
                                    <div class="mt-2 rounded-xl border border-slate-200 overflow-hidden">
                                        <span class="block text-[10px] font-bold text-emerald-800 bg-emerald-50 px-2 py-1 border-b border-emerald-100">
                                            Dokumentasi Hasil Penanganan:
                                        </span>
                                        <img src="<?= baseUrl($step['proof_image']) ?>" alt="Bukti Hasil Penanganan" class="w-full max-h-40 object-cover">
                                    </div>
                                <?php endif; ?>

                                <div class="mt-1 text-[10px] text-slate-500">
                                    Petugas: <strong class="text-navy-900"><?= e($step['officer_name']) ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>

</div>

<!-- Script Peta Detail Lokasi -->
<?php if (!empty($report['latitude']) && !empty($report['longitude'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const lat = <?= (float)$report['latitude'] ?>;
    const lng = <?= (float)$report['longitude'] ?>;

    const detailMap = L.map('detail-map', {
        scrollWheelZoom: false
    }).setView([lat, lng], 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap kontributor'
    }).addTo(detailMap);

    const marker = L.marker([lat, lng]).addTo(detailMap);
    marker.bindPopup(`<strong>Lokasi Pengaduan:</strong><br><?= e($report['address']) ?>`).openPopup();
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
