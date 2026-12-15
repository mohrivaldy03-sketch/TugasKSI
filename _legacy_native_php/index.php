<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helper.php';

$pdo = getDB();
$currentUser = getCurrentUser();

// Metrik Ringkasan Data
$statsStmt = $pdo->query("SELECT 
    COUNT(*) AS total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved
FROM reports");
$stats = $statsStmt->fetch() ?: ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'resolved' => 0];

$resolvedPercent = $stats['total'] > 0 ? round(($stats['resolved'] / $stats['total']) * 100) : 0;

// Ambil Kategori untuk Filter
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// Parameter Pencarian & Filter
$search = trim($_GET['q'] ?? '');
$filterCat = trim($_GET['kategori'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');

// Bangun Kueri Laporan
$query = "SELECT r.*, c.name AS category_name, c.slug AS category_slug, u.name AS user_name 
          FROM reports r
          JOIN categories c ON r.category_id = c.id
          JOIN users u ON r.user_id = u.id
          WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND (r.title LIKE :search OR r.ticket_number LIKE :search OR r.address LIKE :search OR r.description LIKE :search)";
    $params['search'] = "%{$search}%";
}

if ($filterCat !== '') {
    $query .= " AND c.slug = :cat";
    $params['cat'] = $filterCat;
}

if ($filterStatus !== '') {
    $query .= " AND r.status = :status";
    $params['status'] = $filterStatus;
}

$query .= " ORDER BY r.created_at DESC";
$reportStmt = $pdo->prepare($query);
$reportStmt->execute($params);
$reports = $reportStmt->fetchAll();

// Siapkan Data Titik Koordinat untuk Peta Sebaran
$mapPoints = [];
foreach ($reports as $r) {
    if (!empty($r['latitude']) && !empty($r['longitude'])) {
        $meta = getStatusMeta($r['status']);
        $mapPoints[] = [
            'id'       => $r['id'],
            'ticket'   => $r['ticket_number'],
            'title'    => e($r['title']),
            'category' => e($r['category_name']),
            'address'  => e($r['address']),
            'status'   => $r['status'],
            'status_label' => $meta['label'],
            'lat'      => (float)$r['latitude'],
            'lng'      => (float)$r['longitude'],
            'url'      => baseUrl('report_detail.php?ticket=' . urlencode($r['ticket_number']))
        ];
    }
}

$pageTitle = 'Beranda - Pengawasan Lingkungan Terpadu';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section Modern Blue Gradient -->
<section class="bg-gradient-hero text-white relative overflow-hidden bg-grid-pattern">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-20 relative z-10">
        <div class="max-w-3xl">
            <div class="inline-flex items-center space-x-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md text-blue-100 text-xs font-semibold tracking-wide uppercase mb-6 border border-white/15">
                <span class="w-2 h-2 rounded-full bg-blue-400 animate-pulse"></span>
                <span>Partisipasi Warga Berbasis Fakta & Bukti</span>
            </div>
            
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                Layanan Pengawasan & Penanganan Masalah Lingkungan
            </h1>
            
            <p class="mt-5 text-base sm:text-lg text-blue-100/90 leading-relaxed max-w-2xl">
                Salurkan laporan kerusakan fasilitas jalan, timbunan sampah liar, saluran drainase mampet, dan pencemaran secara transparan dengan koordinat presisi.
            </p>
            
            <div class="mt-8 flex flex-wrap items-center gap-3.5">
                <?php if ($currentUser && in_array($currentUser['role'], ['officer', 'admin'], true)): ?>
                    <a href="<?= baseUrl('officer.php') ?>" class="inline-flex items-center space-x-2 bg-white text-primary-700 hover:bg-blue-50 font-bold px-6 py-3.5 rounded-xl shadow-lg shadow-black/10 transition-all text-sm">
                        <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-7.5-6H19.5A2.25 2.25 0 0121.75 6v12a2.25 2.25 0 01-2.25 2.25H4.5A2.25 2.25 0 012.25 18V6A2.25 2.25 0 014.5 3.75z" />
                        </svg>
                        <span>Buka Ruang Kerja Petugas</span>
                    </a>
                <?php else: ?>
                    <a href="<?= baseUrl('create_report.php') ?>" class="inline-flex items-center space-x-2 bg-white text-primary-700 hover:bg-blue-50 font-bold px-6 py-3.5 rounded-xl shadow-lg shadow-black/10 transition-all text-sm">
                        <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Ajukan Pengaduan Sekarang</span>
                    </a>
                <?php endif; ?>

                <a href="#daftar-laporan" class="inline-flex items-center space-x-2 bg-white/10 hover:bg-white/15 text-white font-semibold px-5 py-3.5 rounded-xl border border-white/20 transition-all text-sm backdrop-blur-sm">
                    <svg class="w-4 h-4 text-blue-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <span>Daftar Pengaduan Terbuka</span>
                </a>

                <a href="<?= baseUrl('map.php') ?>" class="inline-flex items-center space-x-1.5 text-blue-200 hover:text-white font-semibold px-3 py-3 text-sm transition-colors">
                    <span>Lihat Peta Spasial</span>
                    <span>→</span>
                </a>
            </div>
        </div>

        <!-- Kartu Ringkasan Kinerja (Modern Blue Cards) -->
        <div class="mt-14 grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="p-5 bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl">
                <span class="block text-xs font-semibold text-blue-200 uppercase tracking-wider">Total Laporan</span>
                <span class="mt-2 block text-3xl font-extrabold text-white tracking-tight"><?= number_format($stats['total']) ?></span>
                <span class="mt-1 block text-xs text-blue-200/80">Tercatat dalam basis data</span>
            </div>

            <div class="p-5 bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl">
                <span class="block text-xs font-semibold text-amber-200 uppercase tracking-wider">Menunggu Verifikasi</span>
                <span class="mt-2 block text-3xl font-extrabold text-white tracking-tight"><?= number_format($stats['pending']) ?></span>
                <span class="mt-1 block text-xs text-blue-200/80">Antrean validasi awal</span>
            </div>

            <div class="p-5 bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl">
                <span class="block text-xs font-semibold text-blue-300 uppercase tracking-wider">Dalam Penanganan</span>
                <span class="mt-2 block text-3xl font-extrabold text-white tracking-tight"><?= number_format($stats['in_progress']) ?></span>
                <span class="mt-1 block text-xs text-blue-200/80">Tim lapangan diterjunkan</span>
            </div>

            <div class="p-5 bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl">
                <span class="block text-xs font-semibold text-emerald-300 uppercase tracking-wider">Tuntas Diselesaikan</span>
                <span class="mt-2 block text-3xl font-extrabold text-white tracking-tight"><?= number_format($stats['resolved']) ?></span>
                <span class="mt-1 block text-xs text-emerald-300 font-semibold"><?= $resolvedPercent ?>% Tingkat Penanganan</span>
            </div>
        </div>
    </div>
</section>

<!-- Peta Mini Ringkasan Sebaran -->
<?php if (!empty($mapPoints)): ?>
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-10">
    <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-navy-900 uppercase tracking-wider">Pemetaan Titik Pengaduan Warga</h3>
                <p class="text-xs text-slate-500">Klik penanda koordinat pada peta untuk melihat nomor tiket dan ringkasan masalah</p>
            </div>
            <a href="<?= baseUrl('map.php') ?>" class="text-xs font-bold text-primary-600 hover:text-primary-800 inline-flex items-center space-x-1">
                <span>Buka Tampilan Peta Penuh</span>
                <span>→</span>
            </a>
        </div>
        <div id="mini-map" class="w-full h-72 z-10 bg-slate-100"></div>
    </div>
</section>
<?php endif; ?>

<!-- Daftar Laporan & Filter Section -->
<section id="daftar-laporan" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    
    <!-- Filter Toolbar Modern -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-5 mb-8 shadow-xs">
        <form method="GET" action="<?= baseUrl('index.php') ?>#daftar-laporan" class="space-y-4">
            
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5">
                <!-- Search Input -->
                <div class="md:col-span-5">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pencarian Laporan</label>
                    <div class="relative">
                        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nomor tiket, judul masalah, atau lokasi jalan..." 
                               class="w-full pl-9 pr-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 placeholder-slate-400 transition-all">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </div>
                </div>

                <!-- Category Filter -->
                <div class="md:col-span-4">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Klasifikasi Masalah</label>
                    <select name="kategori" class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat['slug']) ?>" <?= $filterCat === $cat['slug'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Status Filter -->
                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Status Penanganan</label>
                    <select name="status" class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                        <option value="">Semua Status</option>
                        <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                        <option value="in_progress" <?= $filterStatus === 'in_progress' ? 'selected' : '' ?>>Sedang Ditindaklanjuti</option>
                        <option value="resolved" <?= $filterStatus === 'resolved' ? 'selected' : '' ?>>Selesai Ditangani</option>
                        <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : '' ?>>Laporan Ditolak</option>
                    </select>
                </div>
            </div>

            <!-- Action Filter Buttons -->
            <div class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs">
                <span class="text-slate-500 font-medium">
                    Menampilkan <strong class="text-navy-900 font-bold"><?= count($reports) ?></strong> berkas pengaduan publik
                </span>
                <div class="flex items-center space-x-2">
                    <?php if ($search !== '' || $filterCat !== '' || $filterStatus !== ''): ?>
                        <a href="<?= baseUrl('index.php') ?>#daftar-laporan" class="px-3.5 py-2 text-slate-600 hover:text-navy-900 border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors font-medium">
                            Atur Ulang Filter
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="px-5 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg font-bold shadow-xs transition-colors">
                        Terapkan Filter
                    </button>
                </div>
            </div>

        </form>
    </div>

    <!-- Grid Kartu Laporan Modern Blue -->
    <?php if (empty($reports)): ?>
        <div class="bg-white border border-slate-200 rounded-2xl p-12 text-center max-w-xl mx-auto shadow-xs">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-primary-600 mx-auto flex items-center justify-center mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m5.231 13.481L15 17.25m-4.5-15H5.625c-.621 0-1.125.504-1.125 1.125v16.5c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-navy-900">Tidak Ada Laporan yang Cocok</h3>
            <p class="text-xs text-slate-500 mt-1">Silakan sesuaikan kata kunci pencarian atau bersihkan parameter filter Anda.</p>
            <div class="mt-4">
                <a href="<?= baseUrl('index.php') ?>" class="inline-block px-4 py-2 text-xs font-bold text-primary-700 bg-primary-50 hover:bg-primary-100 rounded-lg border border-primary-100 transition-colors">
                    Lihat Seluruh Laporan
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($reports as $item): ?>
                <?php
                    $meta = getStatusMeta($item['status']);
                    $detailUrl = baseUrl('report_detail.php?ticket=' . urlencode($item['ticket_number']));
                    
                    if ((int)$item['is_anonymous'] === 1) {
                        $reporterDisplay = 'Warga Terverifikasi (Anonim)';
                    } else {
                        $reporterDisplay = $item['user_name'];
                    }
                ?>
                <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden hover:border-primary-400 hover:shadow-lg hover:shadow-primary-500/5 transition-all duration-200 flex flex-col justify-between group">
                    
                    <!-- Card Body -->
                    <div class="p-5">
                        
                        <!-- Header Bar: Ticket + Status Badge -->
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="inline-flex items-center text-[11px] font-mono font-bold text-slate-600 bg-slate-100 px-2.5 py-0.5 rounded-md">
                                #<?= e($item['ticket_number']) ?>
                            </span>
                            <span class="inline-flex items-center space-x-1.5 text-[11px] font-semibold px-2.5 py-0.5 rounded-full border <?= $meta['class'] ?>">
                                <span class="w-1.5 h-1.5 rounded-full <?= $meta['dot'] ?>"></span>
                                <span><?= $meta['label'] ?></span>
                            </span>
                        </div>

                        <!-- Category Tag -->
                        <div class="mb-2">
                            <span class="text-[11px] font-bold text-primary-600 uppercase tracking-wider">
                                <?= e($item['category_name']) ?>
                            </span>
                        </div>

                        <!-- Title -->
                        <h3 class="text-base font-bold text-navy-900 leading-snug line-clamp-2 group-hover:text-primary-700 transition-colors">
                            <a href="<?= $detailUrl ?>">
                                <?= e($item['title']) ?>
                            </a>
                        </h3>

                        <!-- Description Excerpt -->
                        <p class="mt-2 text-xs text-slate-600 line-clamp-3 leading-relaxed">
                            <?= e($item['description']) ?>
                        </p>

                        <!-- Attached Photo Thumbnail (if exists) -->
                        <?php if (!empty($item['image_url']) && file_exists(__DIR__ . '/' . $item['image_url'])): ?>
                            <div class="mt-3.5 rounded-xl overflow-hidden border border-slate-100 bg-slate-100 h-36">
                                <img src="<?= baseUrl($item['image_url']) ?>" alt="Bukti Lapangan" class="w-full h-full object-cover group-hover:scale-102 transition-transform duration-300">
                            </div>
                        <?php endif; ?>

                        <!-- Location & Date -->
                        <div class="mt-4 pt-3 border-t border-slate-100 space-y-1.5 text-xs text-slate-500">
                            <div class="flex items-start space-x-2">
                                <svg class="w-4 h-4 text-slate-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                </svg>
                                <span class="line-clamp-1"><?= e($item['address']) ?></span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span><?= formatDateIndo($item['created_at']) ?></span>
                            </div>
                        </div>

                    </div>

                    <!-- Card Footer Modern -->
                    <div class="px-5 py-3.5 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between text-xs">
                        <div class="flex items-center space-x-2 text-slate-500">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                            <span class="truncate max-w-[150px]"><?= e($reporterDisplay) ?></span>
                        </div>
                        <a href="<?= $detailUrl ?>" class="font-bold text-primary-600 hover:text-primary-800 flex items-center space-x-1 group-hover:translate-x-0.5 transition-transform">
                            <span>Periksa Detail</span>
                            <span>→</span>
                        </a>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</section>

<!-- Script Leaflet Mini Map -->
<?php if (!empty($mapPoints)): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const mapElement = document.getElementById('mini-map');
    if (!mapElement) return;

    const points = <?= json_encode($mapPoints) ?>;
    const defaultLat = points[0].lat;
    const defaultLng = points[0].lng;
    
    const map = L.map('mini-map', {
        scrollWheelZoom: false
    }).setView([defaultLat, defaultLng], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap kontributor'
    }).addTo(map);

    const bounds = [];

    points.forEach(p => {
        let fillColor = '#f59e0b'; // amber default pending
        if (p.status === 'resolved') fillColor = '#10b981'; // emerald
        if (p.status === 'in_progress') fillColor = '#2563eb'; // royal blue
        if (p.status === 'rejected') fillColor = '#f43f5e'; // rose

        const marker = L.circleMarker([p.lat, p.lng], {
            radius: 8,
            fillColor: fillColor,
            color: '#ffffff',
            weight: 2,
            opacity: 1,
            fillOpacity: 0.95
        }).addTo(map);

        const popupContent = `
            <div style="font-size: 12px; font-family: inherit;">
                <span style="font-family: monospace; font-size: 11px; background: #eff6ff; padding: 2px 4px; border-radius: 4px; font-weight: bold; color: #1d4ed8;">#${p.ticket}</span>
                <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; margin-left: 4px; color: ${fillColor};">[${p.status_label}]</span>
                <h4 style="font-weight: 700; margin-top: 6px; margin-bottom: 4px; font-size: 13px; color: #0f172a;">${p.title}</h4>
                <p style="color: #64748b; font-size: 11px; margin-bottom: 8px;">${p.address}</p>
                <a href="${p.url}" style="color: #2563eb; font-weight: 700; text-decoration: none; font-size: 11px;">Buka Berkas Laporan &rarr;</a>
            </div>
        `;

        marker.bindPopup(popupContent);
        bounds.push([p.lat, p.lng]);
    });

    if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [30, 30] });
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
