<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helper.php';

// Khusus Petugas dan Admin
requireRole(['officer', 'admin']);

$pdo = getDB();
$currentUser = getCurrentUser();

// Proses Aksi Cepat Petugas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (validateCsrf($_POST['csrf_token'] ?? '')) {
        $reportId = (int)($_POST['report_id'] ?? 0);
        
        // 1. Terima & Mulai Tangani Cepat
        if ($_POST['action'] === 'quick_accept') {
            $pdo->prepare("UPDATE reports SET status = 'in_progress' WHERE id = :id")->execute(['id' => $reportId]);
            $pdo->prepare("INSERT INTO report_timeline (report_id, officer_id, status, notes, created_at)
                           VALUES (:rid, :oid, 'in_progress', :notes, NOW())")
                ->execute([
                    'rid'   => $reportId,
                    'oid'   => $currentUser['id'],
                    'notes' => 'Laporan telah diverifikasi oleh Petugas ' . $currentUser['name'] . '. Tim lapangan ditugaskan untuk persiapan penanganan fisik.'
                ]);
            setFlash('success', 'Laporan berhasil diterima dan status beralih ke Sedang Ditindaklanjuti.');
            header('Location: ' . baseUrl('officer.php?tab=in_progress'));
            exit;
        }

        // 2. Pembaharuan Status Lengkap (Catatan + Bukti Foto Hasil)
        if ($_POST['action'] === 'officer_update') {
            $newStatus = trim($_POST['status'] ?? '');
            $notes     = trim($_POST['notes'] ?? '');
            $allowedStatus = ['in_progress', 'resolved', 'rejected'];

            if (!in_array($newStatus, $allowedStatus, true) || $notes === '') {
                setFlash('error', 'Silakan pilih status penanganan dan tuliskan catatan resmi hasil penanganan.');
            } else {
                $proofUrl = null;
                if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
                    $ext = pathinfo($_FILES['proof_image']['name'], PATHINFO_EXTENSION);
                    $newName = 'bukti_kerja_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . strtolower($ext);
                    $dir = __DIR__ . '/uploads/reports';
                    if (!is_dir($dir)) mkdir($dir, 0777, true);
                    if (move_uploaded_file($_FILES['proof_image']['tmp_name'], $dir . '/' . $newName)) {
                        $proofUrl = 'uploads/reports/' . $newName;
                    }
                }

                $pdo->prepare("UPDATE reports SET status = :status WHERE id = :id")->execute(['status' => $newStatus, 'id' => $reportId]);
                $pdo->prepare("INSERT INTO report_timeline (report_id, officer_id, status, notes, proof_image, created_at)
                               VALUES (:rid, :oid, :st, :notes, :proof, NOW())")
                    ->execute([
                        'rid'   => $reportId,
                        'oid'   => $currentUser['id'],
                        'st'    => $newStatus,
                        'notes' => $notes,
                        'proof' => $proofUrl
                    ]);

                setFlash('success', 'Status pengaduan berhasil diperbarui dan dicatat dalam log audit resmi.');
                header('Location: ' . baseUrl('officer.php?tab=' . $newStatus));
                exit;
            }
        }
    }
}

// Tab Aktif
$tab = $_GET['tab'] ?? 'pending';
if (!in_array($tab, ['pending', 'in_progress', 'resolved', 'rejected'], true)) {
    $tab = 'pending';
}

// Statistik Kerja Petugas
$workStats = $pdo->query("SELECT 
    COUNT(*) AS total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected
FROM reports")->fetch();

// Ambil Laporan Berdasarkan Tab Kerja
$stmt = $pdo->prepare("SELECT r.*, c.name AS category_name, u.name AS user_name, u.email AS user_email, u.phone AS user_phone
                      FROM reports r
                      JOIN categories c ON r.category_id = c.id
                      JOIN users u ON r.user_id = u.id
                      WHERE r.status = :status
                      ORDER BY r.created_at ASC");
$stmt->execute(['status' => $tab]);
$items = $stmt->fetchAll();

$pageTitle = 'Ruang Kerja Petugas Lapangan';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Top Header Petugas -->
    <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
            <div class="flex items-center space-x-2 text-xs font-bold text-primary-600 uppercase tracking-wider mb-1">
                <span>Ruang Operasional Petugas</span>
                <span>•</span>
                <span>Role 2: Eksekusi & Penanganan</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">Antrean Eksekusi Laporan Lapangan</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Tinjau pengaduan warga yang masuk, verifikasi kontak pelapor, dan perbarui progres pengerjaan di lapangan.
            </p>
        </div>

        <div class="flex items-center space-x-2">
            <span class="inline-flex items-center px-3.5 py-1.5 rounded-xl bg-blue-50 text-primary-700 text-xs font-bold border border-blue-200">
                Petugas Aktif: <?= e($currentUser['name']) ?>
            </span>
        </div>
    </div>

    <!-- Ringkasan Alur Kerja Petugas (Tab Filter Cards) -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        
        <a href="<?= baseUrl('officer.php?tab=pending') ?>" 
           class="p-4 rounded-2xl border transition-all <?= $tab === 'pending' ? 'bg-amber-500 text-white border-amber-600 shadow-md shadow-amber-500/20' : 'bg-white border-slate-200 hover:border-amber-300' ?>">
            <span class="block text-xs font-bold uppercase tracking-wider <?= $tab === 'pending' ? 'text-amber-100' : 'text-slate-500' ?>">1. Perlu Validasi Masuk</span>
            <span class="mt-2 block text-3xl font-extrabold"><?= (int)$workStats['pending'] ?></span>
            <span class="text-[11px] <?= $tab === 'pending' ? 'text-amber-100' : 'text-amber-700 font-semibold' ?>">Menunggu konfirmasi</span>
        </a>

        <a href="<?= baseUrl('officer.php?tab=in_progress') ?>" 
           class="p-4 rounded-2xl border transition-all <?= $tab === 'in_progress' ? 'bg-primary-600 text-white border-primary-700 shadow-md shadow-primary-500/20' : 'bg-white border-slate-200 hover:border-primary-300' ?>">
            <span class="block text-xs font-bold uppercase tracking-wider <?= $tab === 'in_progress' ? 'text-blue-100' : 'text-slate-500' ?>">2. Sedang Dikerjakan</span>
            <span class="mt-2 block text-3xl font-extrabold"><?= (int)$workStats['in_progress'] ?></span>
            <span class="text-[11px] <?= $tab === 'in_progress' ? 'text-blue-100' : 'text-primary-700 font-semibold' ?>">Unit lapangan aktif</span>
        </a>

        <a href="<?= baseUrl('officer.php?tab=resolved') ?>" 
           class="p-4 rounded-2xl border transition-all <?= $tab === 'resolved' ? 'bg-emerald-600 text-white border-emerald-700 shadow-md shadow-emerald-500/20' : 'bg-white border-slate-200 hover:border-emerald-300' ?>">
            <span class="block text-xs font-bold uppercase tracking-wider <?= $tab === 'resolved' ? 'text-emerald-100' : 'text-slate-500' ?>">3. Tuntas Selesai</span>
            <span class="mt-2 block text-3xl font-extrabold"><?= (int)$workStats['resolved'] ?></span>
            <span class="text-[11px] <?= $tab === 'resolved' ? 'text-emerald-100' : 'text-emerald-700 font-semibold' ?>">Telah diperbaiki</span>
        </a>

        <a href="<?= baseUrl('officer.php?tab=rejected') ?>" 
           class="p-4 rounded-2xl border transition-all <?= $tab === 'rejected' ? 'bg-rose-600 text-white border-rose-700 shadow-md shadow-rose-500/20' : 'bg-white border-slate-200 hover:border-rose-300' ?>">
            <span class="block text-xs font-bold uppercase tracking-wider <?= $tab === 'rejected' ? 'text-rose-100' : 'text-slate-500' ?>">4. Laporan Ditolak</span>
            <span class="mt-2 block text-3xl font-extrabold"><?= (int)$workStats['rejected'] ?></span>
            <span class="text-[11px] <?= $tab === 'rejected' ? 'text-rose-100' : 'text-slate-500' ?>">Tidak memenuhi syarat</span>
        </a>

    </div>

    <!-- Konten Daftar Kerja Petugas -->
    <div class="space-y-6">
        
        <?php if (empty($items)): ?>
            <div class="bg-white border border-slate-200 rounded-2xl p-12 text-center max-w-md mx-auto shadow-xs">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-primary-600 mx-auto flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h4 class="text-sm font-bold text-navy-900">Tidak Ada Laporan di Antrean Ini</h4>
                <p class="text-xs text-slate-500 mt-1">Saat ini tidak ada berkas pengaduan dalam kategori tab ini.</p>
            </div>
        <?php else: ?>
            <?php foreach ($items as $rep): ?>
                <?php $meta = getStatusMeta($rep['status']); ?>
                <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs hover:border-primary-300 transition-colors">
                    
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">
                        
                        <!-- Info Utama Laporan -->
                        <div class="space-y-3 flex-grow">
                            
                            <!-- Badges -->
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200">
                                    #<?= e($rep['ticket_number']) ?>
                                </span>
                                <span class="text-xs font-bold text-primary-700 bg-primary-50 px-2.5 py-0.5 rounded-md">
                                    <?= e($rep['category_name']) ?>
                                </span>
                                <span class="inline-flex items-center space-x-1.5 text-xs font-semibold px-2.5 py-0.5 rounded-full border <?= $meta['class'] ?>">
                                    <span class="w-1.5 h-1.5 rounded-full <?= $meta['dot'] ?>"></span>
                                    <span><?= $meta['label'] ?></span>
                                </span>
                            </div>

                            <!-- Judul & Lokasi -->
                            <div>
                                <h3 class="text-lg font-bold text-navy-900 leading-snug">
                                    <a href="<?= baseUrl('report_detail.php?ticket=' . urlencode($rep['ticket_number'])) ?>" class="hover:text-primary-600 transition-colors">
                                        <?= e($rep['title']) ?>
                                    </a>
                                </h3>
                                <div class="mt-1 flex items-center space-x-2 text-xs text-slate-500">
                                    <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                    </svg>
                                    <span><?= e($rep['address']) ?></span>
                                    <span>•</span>
                                    <span>Masuk: <?= formatDateIndo($rep['created_at']) ?></span>
                                </div>
                            </div>

                            <!-- Uraian Masalah -->
                            <p class="text-xs text-slate-600 leading-relaxed bg-slate-50 p-3.5 rounded-xl border border-slate-100">
                                <?= e($rep['description']) ?>
                            </p>

                            <!-- Foto Lapangan jika ada -->
                            <?php if (!empty($rep['image_url']) && file_exists(__DIR__ . '/' . $rep['image_url'])): ?>
                                <div class="flex items-center space-x-3 pt-1">
                                    <span class="text-xs font-semibold text-slate-500">Foto Bukti Awal:</span>
                                    <a href="<?= baseUrl($rep['image_url']) ?>" target="_blank" class="text-xs font-bold text-primary-600 hover:underline inline-flex items-center space-x-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                        </svg>
                                        <span>Buka Lampiran Gambar</span>
                                    </a>
                                </div>
                            <?php endif; ?>

                            <!-- Kontak Pelapor Khusus Petugas (Verifikasi Lapangan) -->
                            <div class="p-3 bg-blue-50/70 border border-blue-100 rounded-xl text-xs flex flex-wrap items-center gap-4 text-slate-700">
                                <div>
                                    <span class="text-slate-500">Pelapor:</span>
                                    <strong class="text-navy-900"><?= e($rep['user_name']) ?></strong>
                                    <?php if ((int)$rep['is_anonymous'] === 1): ?>
                                        <span class="text-[10px] text-primary-700 font-semibold">[Publik: Anonim]</span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <span class="text-slate-500">No. WhatsApp/Telepon:</span>
                                    <a href="tel:<?= e($rep['user_phone']) ?>" class="font-bold text-primary-700 hover:underline"><?= e($rep['user_phone']) ?></a>
                                </div>
                                <div>
                                    <span class="text-slate-500">Email:</span>
                                    <span class="text-slate-800"><?= e($rep['user_email']) ?></span>
                                </div>
                            </div>

                        </div>

                        <!-- Panel Aksi Cepat Petugas Lapangan -->
                        <div class="lg:w-80 flex-shrink-0 bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3">
                            <span class="block text-xs font-bold text-navy-900 uppercase tracking-wider">Aksi Penanganan Petugas</span>
                            
                            <?php if ($rep['status'] === 'pending'): ?>
                                <!-- Aksi 1: Terima & Mulai Kerjakan -->
                                <form method="POST" action="<?= baseUrl('officer.php') ?>">
                                    <input type="hidden" name="action" value="quick_accept">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="report_id" value="<?= $rep['id'] ?>">
                                    
                                    <button type="submit" class="w-full py-2.5 px-4 bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors flex items-center justify-center space-x-1.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                        <span>Verifikasi & Mulai Tangani</span>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <!-- Form Update Status Mandiri -->
                            <button type="button" onclick="document.getElementById('modal-update-<?= $rep['id'] ?>').classList.toggle('hidden')" 
                                    class="w-full py-2 px-4 bg-white border border-slate-300 hover:bg-slate-100 text-slate-800 font-bold text-xs rounded-xl transition-colors">
                                Input Catatan / Selesaikan Penanganan
                            </button>

                            <a href="<?= baseUrl('report_detail.php?ticket=' . urlencode($rep['ticket_number'])) ?>" 
                               class="w-full py-2 px-4 bg-transparent hover:text-primary-700 text-slate-600 font-semibold text-xs text-center block transition-colors">
                                Lihat Berkas & Garis Waktu Lengkap &rarr;
                            </a>

                            <!-- Modal Form Update Eksekusi -->
                            <div id="modal-update-<?= $rep['id'] ?>" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                                <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200">
                                    
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-200 mb-4">
                                        <div>
                                            <h4 class="text-sm font-bold text-navy-900">Perbarui Eksekusi Penanganan</h4>
                                            <span class="text-xs font-mono text-slate-500">Tiket #<?= e($rep['ticket_number']) ?></span>
                                        </div>
                                        <button type="button" onclick="document.getElementById('modal-update-<?= $rep['id'] ?>').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg font-bold">✕</button>
                                    </div>

                                    <form method="POST" action="<?= baseUrl('officer.php') ?>" enctype="multipart/form-data" class="space-y-4 text-xs">
                                        <input type="hidden" name="action" value="officer_update">
                                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                        <input type="hidden" name="report_id" value="<?= $rep['id'] ?>">

                                        <div>
                                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Status Penanganan</label>
                                            <select name="status" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                                                <option value="in_progress" <?= $rep['status'] === 'in_progress' ? 'selected' : '' ?>>Sedang Ditindaklanjuti (Di Lapangan)</option>
                                                <option value="resolved" <?= $rep['status'] === 'resolved' ? 'selected' : '' ?>>Selesai Ditangani (Tuntas)</option>
                                                <option value="rejected" <?= $rep['status'] === 'rejected' ? 'selected' : '' ?>>Tolak Laporan (Tidak Valid / Diluar Wewenang)</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Unggah Foto Bukti Hasil Pengerjaan</label>
                                            <input type="file" name="proof_image" accept="image/*" class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-primary-700 hover:file:bg-blue-100">
                                            <span class="text-[10px] text-slate-400 block mt-1">Sertakan foto kondisi setelah jalan ditambal, sampah dibersihkan, dll.</span>
                                        </div>

                                        <div>
                                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Catatan Resmi Petugas Penanggung Jawab</label>
                                            <textarea name="notes" rows="4" required placeholder="Jelaskan tindakan teknis yang telah dikerjakan di lokasi, unit yang ditugaskan, atau alasan penolakan..."
                                                      class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50"></textarea>
                                        </div>

                                        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-200">
                                            <button type="button" onclick="document.getElementById('modal-update-<?= $rep['id'] ?>').classList.add('hidden')" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-50 font-semibold">
                                                Batal
                                            </button>
                                            <button type="submit" class="px-5 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg font-bold shadow-xs">
                                                Simpan Progres Resmi
                                            </button>
                                        </div>
                                    </form>

                                </div>
                            </div>

                        </div>

                    </div>

                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
