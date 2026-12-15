<?php
/**
 * Skrip Inisialisasi & Seeder Basis Data
 * Sistem Pengaduan Lingkungan Terpadu
 */

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'lapor_lingkungan');
define('DB_USER', 'root');
define('DB_PASS', '');

echo "=== Memulai Inisialisasi Basis Data ===\n";

try {
    // 1. Hubungkan ke MySQL Server
    $serverPdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Buat Database jika belum ada
    $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    echo "[✓] Basis data '" . DB_NAME . "' siap.\n";

    // 2. Hubungkan langsung ke database
    $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // 3. Eksekusi Skema Tabel
    $schemaFile = __DIR__ . '/database/schema.sql';
    if (!file_exists($schemaFile)) {
        die("[!] File skema database/schema.sql tidak ditemukan.\n");
    }

    $sql = file_get_contents($schemaFile);
    $pdo->exec($sql);
    echo "[✓] Tabel-tabel sistem berhasil dibuat.\n";

    // 4. Seeder Kategori
    $categories = [
        [
            'name'        => 'Persampahan & Kebersihan Lingkungan',
            'slug'        => 'persampahan-kebersihan',
            'description' => 'Tumpukan sampah liar, keterlambatan pengangkutan sampah, dan kebersihan ruang publik.',
            'color_code'  => 'slate'
        ],
        [
            'name'        => 'Kerusakan Jalan & Fasilitas Lalu Lintas',
            'slug'        => 'kerusakan-jalan',
            'description' => 'Jalan berlubang, trotoar rusak, pembatas jalan copot, rambu roboh.',
            'color_code'  => 'slate'
        ],
        [
            'name'        => 'Saluran Air, Drainase & Risiko Banjir',
            'slug'        => 'drainase-banjir',
            'description' => 'Saluran drainase mampet, sedimentasi parit, tanggul bocor, dan genangan air.',
            'color_code'  => 'slate'
        ],
        [
            'name'        => 'Penerangan Jalan Umum (PJU) & Listrik Fasum',
            'slug'        => 'penerangan-jalan',
            'description' => 'Lampu jalan padam, kabel menjuntai, dan gangguan kelistrikan fasilitas umum.',
            'color_code'  => 'slate'
        ],
        [
            'name'        => 'Pohon Rawan Tumbang & RTH',
            'slug'        => 'pohon-tumbang-rth',
            'description' => 'Dahan pohon menutupi kabel listrik, pohon keropos berisiko roboh, dan taman kota.',
            'color_code'  => 'slate'
        ],
        [
            'name'        => 'Pencemaran Limbah & Kualitas Udara',
            'slug'        => 'pencemaran-limbah-udara',
            'description' => 'Pembuangan limbah cair sembarangan, pembakaran sampah ilegal, polusi bau menyengat.',
            'color_code'  => 'slate'
        ]
    ];

    $catStmt = $pdo->prepare("INSERT INTO `categories` (`name`, `slug`, `description`, `color_code`) 
        VALUES (:name, :slug, :description, :color_code)
        ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`)");

    foreach ($categories as $cat) {
        $catStmt->execute($cat);
    }
    echo "[✓] Data referensi kategori berhasil disiapkan.\n";

    // 5. Seeder Pengguna Awal
    $users = [
        [
            'name'     => 'Administrator Resmi',
            'email'    => 'admin@lapor.go.id',
            'phone'    => '081234567890',
            'password' => password_hash('adminpassword123', PASSWORD_BCRYPT),
            'role'     => 'admin'
        ],
        [
            'name'     => 'Petugas Respons Lapangan',
            'email'    => 'petugas@lapor.go.id',
            'phone'    => '081234567891',
            'password' => password_hash('petugaspassword123', PASSWORD_BCRYPT),
            'role'     => 'officer'
        ],
        [
            'name'     => 'Budi Pratama S.T.',
            'email'    => 'warga@gmail.com',
            'phone'    => '081298765432',
            'password' => password_hash('wargapassword123', PASSWORD_BCRYPT),
            'role'     => 'citizen'
        ],
        [
            'name'     => 'Siti Rahmawati',
            'email'    => 'siti.rahma@gmail.com',
            'phone'    => '081345678910',
            'password' => password_hash('wargapassword123', PASSWORD_BCRYPT),
            'role'     => 'citizen'
        ]
    ];

    $userStmt = $pdo->prepare("INSERT INTO `users` (`name`, `email`, `phone`, `password`, `role`) 
        VALUES (:name, :email, :phone, :password, :role)
        ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `phone` = VALUES(`phone`)");

    foreach ($users as $u) {
        $userStmt->execute($u);
    }
    echo "[✓] Akun pengguna resmi & warga berhasil disiapkan.\n";

    // Dapatkan ID akun
    $adminId   = $pdo->query("SELECT id FROM users WHERE email = 'admin@lapor.go.id'")->fetchColumn();
    $officerId = $pdo->query("SELECT id FROM users WHERE email = 'petugas@lapor.go.id'")->fetchColumn();
    $budiId    = $pdo->query("SELECT id FROM users WHERE email = 'warga@gmail.com'")->fetchColumn();
    $sitiId    = $pdo->query("SELECT id FROM users WHERE email = 'siti.rahma@gmail.com'")->fetchColumn();

    // Dapatkan ID kategori
    $catSampah   = $pdo->query("SELECT id FROM categories WHERE slug = 'persampahan-kebersihan'")->fetchColumn();
    $catJalan    = $pdo->query("SELECT id FROM categories WHERE slug = 'kerusakan-jalan'")->fetchColumn();
    $catDrainase = $pdo->query("SELECT id FROM categories WHERE slug = 'drainase-banjir'")->fetchColumn();
    $catPJU      = $pdo->query("SELECT id FROM categories WHERE slug = 'penerangan-jalan'")->fetchColumn();

    // 6. Seeder Laporan Contoh Formal
    $reports = [
        [
            'ticket_number' => 'LP-20261101-92A1',
            'user_id'       => $budiId,
            'category_id'   => $catJalan,
            'title'         => 'Kerusakan Aspal Berlubang Rawan Kecelakaan di Ruas Jalan Sudirman Km 4',
            'description'   => 'Ditemukan dua lubang sedalam kurang lebih 15 cm pada jalur lambat sebelah kiri arah jembatan layang. Kondisi ini sangat membahayakan pengendara sepeda motor terutama pada malam hari atau saat hujan tergenang air.',
            'address'       => 'Jl. Jenderal Sudirman No. 42, RT 03/RW 05, Kelurahan Karet Semanggi',
            'latitude'      => -6.21980000,
            'longitude'     => 106.81850000,
            'image_url'     => null,
            'is_anonymous'  => 0,
            'status'        => 'resolved',
            'upvotes_count' => 14,
            'created_at'    => '2026-10-28 09:15:00',
            'timeline'      => [
                [
                    'officer_id' => $officerId,
                    'status'     => 'pending',
                    'notes'      => 'Laporan terdaftar dan dokumen pendukung dinyatakan valid oleh tim verifikasi data pengaduan.',
                    'created_at' => '2026-10-28 10:00:00'
                ],
                [
                    'officer_id' => $officerId,
                    'status'     => 'in_progress',
                    'notes'      => 'Unit Penanganan Cepat Dinas Bina Marga telah diterjunkan ke lokasi untuk pemasangan tanda pengaman dan persiapan pengaspalan patching.',
                    'created_at' => '2026-10-29 08:30:00'
                ],
                [
                    'officer_id' => $officerId,
                    'status'     => 'resolved',
                    'notes'      => 'Penambalan aspal pada dua titik lubang telah diselesaikan sepenuhnya. Arus lalu lintas telah kembali normal dan aman dilintasi.',
                    'created_at' => '2026-10-30 16:45:00'
                ]
            ]
        ],
        [
            'ticket_number' => 'LP-20261102-14F8',
            'user_id'       => $sitiId,
            'category_id'   => $catSampah,
            'title'         => 'Penumpukan Sampah Domestik Liar di Lahan Kosong Samping Pemukiman',
            'description'   => 'Terdapat pembuangan sampah liar tak berizin yang menumpuk selama lebih dari satu pekan dan menimbulkan bau menyengat hingga ke radius pemukiman warga terdekat. Dikhawatirkan menimbulkan sumber penyakit.',
            'address'       => 'Jl. Pahlawan Karya RT 04/RW 02, Dekat Perlintasan Rel',
            'latitude'      => -6.19500000,
            'longitude'     => 106.83200000,
            'image_url'     => null,
            'is_anonymous'  => 1, // Anonim
            'status'        => 'in_progress',
            'upvotes_count' => 8,
            'created_at'    => '2026-11-01 14:20:00',
            'timeline'      => [
                [
                    'officer_id' => $officerId,
                    'status'     => 'pending',
                    'notes'      => 'Laporan telah diverifikasi oleh petugas jaga. Identitas pelapor dirahasiakan sesuai permintaan sistem privasi.',
                    'created_at' => '2026-11-01 15:00:00'
                ],
                [
                    'officer_id' => $officerId,
                    'status'     => 'in_progress',
                    'notes'      => 'Truk armada pengangkut dari Sudin Lingkungan Hidup telah dijadwalkan untuk pengangkutan massal dan pembersihan lahan pada giliran kerja pertama.',
                    'created_at' => '2026-11-02 08:00:00'
                ]
            ]
        ],
        [
            'ticket_number' => 'LP-20261102-77C3',
            'user_id'       => $budiId,
            'category_id'   => $catPJU,
            'title'         => 'Matinya Tiga Titik Lampu Penerangan Jalan Umum Menimbulkan Kerawanan',
            'description'   => 'Lampu PJU pada tiga tiang berurutan tidak menyala sejak dua malam terakhir. Kondisi jalan sangat gelap gulita dan memicu kerawanan tindak kejahatan serta bahaya keselamatan pengendara.',
            'address'       => 'Jl. Melati Raya Depan Gang 7, Blok D',
            'latitude'      => -6.22500000,
            'longitude'     => 106.84000000,
            'image_url'     => null,
            'is_anonymous'  => 0,
            'status'        => 'pending',
            'upvotes_count' => 3,
            'created_at'    => '2026-11-02 18:30:00',
            'timeline'      => [
                [
                    'officer_id' => $adminId,
                    'status'     => 'pending',
                    'notes'      => 'Laporan baru diterima dalam antrean verifikasi teknis Dinas Perhubungan & Kelistrikan.',
                    'created_at' => '2026-11-02 18:35:00'
                ]
            ]
        ]
    ];

    $checkReport = $pdo->prepare("SELECT id FROM reports WHERE ticket_number = :tn");
    $insertReport = $pdo->prepare("INSERT INTO `reports` 
        (`ticket_number`, `user_id`, `category_id`, `title`, `description`, `address`, `latitude`, `longitude`, `image_url`, `is_anonymous`, `status`, `upvotes_count`, `created_at`)
        VALUES (:ticket_number, :user_id, :category_id, :title, :description, :address, :latitude, :longitude, :image_url, :is_anonymous, :status, :upvotes_count, :created_at)");

    $insertTimeline = $pdo->prepare("INSERT INTO `report_timeline` (`report_id`, `officer_id`, `status`, `notes`, `created_at`)
        VALUES (:report_id, :officer_id, :status, :notes, :created_at)");

    foreach ($reports as $rep) {
        $checkReport->execute(['tn' => $rep['ticket_number']]);
        $existingId = $checkReport->fetchColumn();

        if (!$existingId) {
            $insertReport->execute([
                'ticket_number' => $rep['ticket_number'],
                'user_id'       => $rep['user_id'],
                'category_id'   => $rep['category_id'],
                'title'         => $rep['title'],
                'description'   => $rep['description'],
                'address'       => $rep['address'],
                'latitude'      => $rep['latitude'],
                'longitude'     => $rep['longitude'],
                'image_url'     => $rep['image_url'],
                'is_anonymous'  => $rep['is_anonymous'],
                'status'        => $rep['status'],
                'upvotes_count' => $rep['upvotes_count'],
                'created_at'    => $rep['created_at'],
            ]);
            $reportId = $pdo->lastInsertId();

            if (!empty($rep['timeline'])) {
                foreach ($rep['timeline'] as $tl) {
                    $insertTimeline->execute([
                        'report_id'  => $reportId,
                        'officer_id' => $tl['officer_id'],
                        'status'     => $tl['status'],
                        'notes'      => $tl['notes'],
                        'created_at' => $tl['created_at'],
                    ]);
                }
            }
        }
    }
    echo "[✓] Laporan percontohan resmi berhasil diimpor.\n";

    // Buat direktori upload jika belum ada
    $uploadDir = __DIR__ . '/uploads/reports';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
        echo "[✓] Direktori unggahan 'uploads/reports' berhasil dibuat.\n";
    }

    echo "\n=== Inisialisasi Berhasil Selesai ===\n";
    echo "Akun Administrator: admin@lapor.go.id / adminpassword123\n";
    echo "Akun Petugas Lapangan: petugas@lapor.go.id / petugaspassword123\n";
    echo "Akun Warga / Pelapor: warga@gmail.com / wargapassword123\n";

} catch (PDOException $e) {
    echo "[!] Kesalahan Basis Data: " . $e->getMessage() . "\n";
    exit(1);
}
