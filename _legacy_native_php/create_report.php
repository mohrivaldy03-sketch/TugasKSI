<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helper.php';

// Pastikan pengguna sudah masuk
requireLogin(baseUrl('create_report.php'));

$pdo = getDB();
$currentUser = getCurrentUser();
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

$error = '';
$ticketNumber = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Validasi keamanan formulir kedaluwarsa. Silakan muat ulang halaman.';
    } else {
        $title       = trim($_POST['title'] ?? '');
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $address     = trim($_POST['address'] ?? '');
        $lat         = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null;
        $lng         = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;
        $description = trim($_POST['description'] ?? '');
        $isAnonymous = isset($_POST['is_anonymous']) ? 1 : 0;
        $agreement   = isset($_POST['agreement']) ? 1 : 0;

        if ($title === '' || $categoryId <= 0 || $address === '' || $description === '') {
            $error = 'Seluruh kolom wajib (Judul, Kategori, Alamat, dan Deskripsi) harus diisi.';
        } elseif (!$agreement) {
            $error = 'Anda wajib menyetujui pernyataan kebenaran data faktual sebelum mengirim laporan.';
        } else {
            $imageUrl = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $fileTmp   = $_FILES['photo']['tmp_name'];
                $fileSize  = $_FILES['photo']['size'];
                $fileInfo  = getimagesize($fileTmp);
                
                $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];

                if (!$fileInfo || !in_array($fileInfo['mime'], $allowedMime, true)) {
                    $error = 'Format berkas bukti tidak sah. Hanya file gambar (JPG, PNG, WebP) yang diperkenankan.';
                } elseif ($fileSize > 5 * 1024 * 1024) {
                    $error = 'Ukuran berkas melebihi batas maksimal 5 MB.';
                } else {
                    $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                    $newFileName = 'bukti_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
                    $targetDir = __DIR__ . '/uploads/reports';
                    if (!is_dir($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    $targetPath = $targetDir . '/' . $newFileName;

                    if (move_uploaded_file($fileTmp, $targetPath)) {
                        $imageUrl = 'uploads/reports/' . $newFileName;
                    } else {
                        $error = 'Gagal menyimpan berkas foto ke server penyimpanan.';
                    }
                }
            }

            if ($error === '') {
                $ticket = generateTicketNumber();

                $stmt = $pdo->prepare("INSERT INTO reports 
                    (ticket_number, user_id, category_id, title, description, address, latitude, longitude, image_url, is_anonymous, status, created_at)
                    VALUES (:ticket_number, :user_id, :category_id, :title, :description, :address, :latitude, :longitude, :image_url, :is_anonymous, 'pending', NOW())");

                $stmt->execute([
                    'ticket_number' => $ticket,
                    'user_id'       => $currentUser['id'],
                    'category_id'   => $categoryId,
                    'title'         => $title,
                    'description'   => $description,
                    'address'       => $address,
                    'latitude'      => $lat,
                    'longitude'     => $lng,
                    'image_url'     => $imageUrl,
                    'is_anonymous'  => $isAnonymous,
                ]);

                $reportId = $pdo->lastInsertId();

                $tlStmt = $pdo->prepare("INSERT INTO report_timeline (report_id, officer_id, status, notes, created_at) 
                    VALUES (:report_id, :officer_id, 'pending', :notes, NOW())");
                $tlStmt->execute([
                    'report_id'  => $reportId,
                    'officer_id' => $currentUser['id'],
                    'notes'      => 'Pengaduan resmi didaftarkan oleh pelapor dan masuk dalam antrean verifikasi petugas operasional.'
                ]);

                setFlash('success', "Pengaduan berhasil diajukan dengan nomor tiket resmi #{$ticket}. Pantau status tindak lanjut berkala.");
                header('Location: ' . baseUrl('report_detail.php?ticket=' . urlencode($ticket)));
                exit;
            }
        }
    }
}

$pageTitle = 'Ajukan Pengaduan Masalah Lingkungan';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 py-10">
    
    <!-- Header Formulir -->
    <div class="mb-8 border-b border-slate-200 pb-5">
        <div class="flex items-center space-x-2 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
            <a href="<?= baseUrl('index.php') ?>" class="hover:text-primary-600">Beranda</a>
            <span>/</span>
            <span class="text-navy-900 font-bold">Formulir Pengaduan</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">Formulir Pengaduan Masalah Lingkungan</h1>
        <p class="text-xs sm:text-sm text-slate-600 mt-1">
            Laporan Anda akan dicatat dalam register resmi. Pastikan menyertakan keterangan lokasi dan bukti visual yang akurat.
        </p>
    </div>

    <!-- Alert Error -->
    <?php if (!empty($error)): ?>
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm rounded-xl flex items-center space-x-3">
            <svg class="w-5 h-5 flex-shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            <span class="font-medium"><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <!-- Formulir Utama -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-xs">
        <form method="POST" action="<?= baseUrl('create_report.php') ?>" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" id="latitude" name="latitude" value="<?= e($_POST['latitude'] ?? '-6.20880000') ?>">
            <input type="hidden" id="longitude" name="longitude" value="<?= e($_POST['longitude'] ?? '106.84560000') ?>">

            <!-- Profil Pelapor (Readonly Box) -->
            <div class="p-4 bg-primary-50/60 border border-primary-100 rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                <div>
                    <span class="block text-primary-700 font-bold uppercase tracking-wider text-[10px]">Identitas Penanggung Jawab Laporan:</span>
                    <span class="font-bold text-navy-900 text-sm"><?= e($currentUser['name']) ?></span>
                    <span class="text-slate-500 ml-2">(<?= e($currentUser['email']) ?>)</span>
                </div>
                <div class="text-primary-700 font-semibold text-[11px] sm:text-right">
                    Terverifikasi via akun warga resmi
                </div>
            </div>

            <!-- Judul Pengaduan -->
            <div>
                <label for="title" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Judul Pengaduan <span class="text-rose-600">*</span>
                </label>
                <input type="text" id="title" name="title" required
                       value="<?= e($_POST['title'] ?? '') ?>"
                       placeholder="Contoh: Saluran Drainase Meluap dan Mampet Akibat Tumpukan Sampah di Jalan Mawar"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 placeholder-slate-400 transition-all">
                <span class="block text-[11px] text-slate-500 mt-1">Gunakan judul ringkas yang mencerminkan inti permasalahan.</span>
            </div>

            <!-- Kategori Masalah -->
            <div>
                <label for="category_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Klasifikasi Kategori Lingkungan <span class="text-rose-600">*</span>
                </label>
                <select id="category_id" name="category_id" required
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                    <option value="">-- Pilih Klasifikasi Bidang Masalah --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ((int)($_POST['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Alamat & Lokasi -->
            <div>
                <label for="address" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Alamat Lengkap / Patokan Lokasi <span class="text-rose-600">*</span>
                </label>
                <input type="text" id="address" name="address" required
                       value="<?= e($_POST['address'] ?? '') ?>"
                       placeholder="Contoh: Jl. Merpati No. 12, RT 02/RW 04, Depan Pos Ronda Kelurahan Sukamaju"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 placeholder-slate-400 transition-all">
            </div>

            <!-- Peta Pinpoint Lokasi Interaktif -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Tandai Titik Koordinat pada Peta Digital
                    </label>
                    <button type="button" id="btn-gps" class="text-xs text-primary-600 hover:text-primary-800 font-bold inline-flex items-center space-x-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                        </svg>
                        <span>Gunakan Lokasi Perangkat Saya (GPS)</span>
                    </button>
                </div>
                <div class="border border-slate-200 rounded-xl overflow-hidden shadow-2xs">
                    <div id="picker-map" class="w-full h-64 bg-slate-100"></div>
                </div>
                <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500">
                    <span>Geser penanda peta atau klik langsung pada titik masalah yang tepat.</span>
                    <span id="coords-display" class="font-mono text-slate-700 font-semibold">Lat: -6.208800, Lng: 106.845600</span>
                </div>
            </div>

            <!-- Uraian Deskripsi Masalah -->
            <div>
                <label for="description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Uraian Deskripsi & Kronologi Masalah <span class="text-rose-600">*</span>
                </label>
                <textarea id="description" name="description" rows="5" required
                          placeholder="Jelaskan secara mendetail kondisi lapangan, perkiraan lama kejadian, tingkat keparahan, serta dampaknya bagi aktivitas masyarakat di sekitar..."
                          class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 placeholder-slate-400 transition-all"><?= e($_POST['description'] ?? '') ?></textarea>
            </div>

            <!-- Unggah Foto Bukti Dokumentasi -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Unggah Berkas Foto Bukti Kondisi Lapangan (Opsional)
                </label>
                <div class="border-2 border-dashed border-slate-300 rounded-xl p-6 text-center bg-slate-50 hover:bg-blue-50/30 hover:border-primary-400 transition-all cursor-pointer relative" id="dropzone">
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" onchange="previewImage(this)">
                    <div id="dropzone-text" class="space-y-1.5">
                        <svg class="w-8 h-8 text-primary-500 mx-auto" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                        </svg>
                        <p class="text-xs font-semibold text-slate-700">Pilih berkas foto atau seret dan lepas gambar ke sini</p>
                        <p class="text-[11px] text-slate-500">Maksimal 5 MB (Format: JPG, PNG, atau WebP)</p>
                    </div>
                    <!-- Preview Container -->
                    <div id="image-preview-container" class="hidden mt-3">
                        <img id="image-preview" src="#" alt="Pratinjau Foto" class="max-h-48 mx-auto rounded-xl border border-slate-300 shadow-xs">
                        <button type="button" onclick="clearImage()" class="mt-2 text-xs text-rose-600 font-semibold hover:underline">Hapus Foto Terpilih</button>
                    </div>
                </div>
            </div>

            <!-- Pengaturan Privasi & Keamanan (KSI) -->
            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                <div class="flex items-start space-x-3">
                    <input type="checkbox" id="is_anonymous" name="is_anonymous" value="1" <?= isset($_POST['is_anonymous']) ? 'checked' : '' ?>
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <label for="is_anonymous" class="text-xs text-slate-700">
                        <strong class="font-bold text-navy-900">Lindungi Privasi: Samarkan nama saya dari daftar publik (Lapor sebagai Anonim)</strong><br>
                        <span class="text-slate-500 text-[11px]">Nama Anda tidak akan ditampilkan kepada publik di beranda, namun tetap tercatat dalam log audit internal petugas verifikator guna menjamin akuntabilitas data.</span>
                    </label>
                </div>

                <div class="flex items-start space-x-3 border-t border-slate-200 pt-3">
                    <input type="checkbox" id="agreement" name="agreement" value="1" required
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <label for="agreement" class="text-xs text-slate-700">
                        <strong class="font-bold text-navy-900">Pernyataan Kebenaran Data Faktual <span class="text-rose-600">*</span></strong><br>
                        <span class="text-slate-500 text-[11px]">Saya menyatakan dengan sesungguhnya bahwa laporan ini diajukan atas dasar kejadian nyata di lingkungan sekitar tanpa itikad buruk atau fitnah.</span>
                    </label>
                </div>
            </div>

            <!-- Tombol Submit -->
            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-200">
                <a href="<?= baseUrl('index.php') ?>" class="px-5 py-2.5 text-xs font-semibold text-slate-700 hover:text-navy-900 border border-slate-200 rounded-xl hover:bg-slate-50 transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-bold text-sm rounded-xl shadow-md shadow-primary-500/20 transition-all">
                    Kirim Pengaduan Resmi
                </button>
            </div>

        </form>
    </div>

</div>

<!-- Script Peta Pemilih Lokasi (Leaflet) & File Preview -->
<script>
let map, marker;

document.addEventListener('DOMContentLoaded', function() {
    const defaultLat = parseFloat(document.getElementById('latitude').value) || -6.2088;
    const defaultLng = parseFloat(document.getElementById('longitude').value) || 106.8456;

    map = L.map('picker-map').setView([defaultLat, defaultLng], 14);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap kontributor'
    }).addTo(map);

    marker = L.marker([defaultLat, defaultLng], {
        draggable: true
    }).addTo(map);

    function updateCoords(lat, lng) {
        document.getElementById('latitude').value = lat.toFixed(8);
        document.getElementById('longitude').value = lng.toFixed(8);
        document.getElementById('coords-display').innerText = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
    }

    marker.on('dragend', function(e) {
        const pos = e.target.getLatLng();
        updateCoords(pos.lat, pos.lng);
    });

    map.on('click', function(e) {
        marker.setLatLng(e.latlng);
        updateCoords(e.latlng.lat, e.latlng.lng);
    });

    document.getElementById('btn-gps').addEventListener('click', function() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(pos) {
                const userLat = pos.coords.latitude;
                const userLng = pos.coords.longitude;
                map.setView([userLat, userLng], 16);
                marker.setLatLng([userLat, userLng]);
                updateCoords(userLat, userLng);
            }, function() {
                alert('Tidak dapat mendeteksi lokasi perangkat. Pastikan izin lokasi aktif.');
            });
        } else {
            alert('Peramban Anda tidak mendukung penentuan lokasi otomatis.');
        }
    });
});

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('image-preview').src = e.target.result;
            document.getElementById('image-preview-container').classList.remove('hidden');
            document.getElementById('dropzone-text').classList.add('hidden');
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function clearImage() {
    const input = document.getElementById('photo');
    input.value = '';
    document.getElementById('image-preview').src = '#';
    document.getElementById('image-preview-container').classList.add('hidden');
    document.getElementById('dropzone-text').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
