<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Report;
use App\Models\ReportTimeline;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Pengguna (3 Peran)
        $termsVersion = (string) config('terms.current_version', '1.0');
        $now = now();

        $admin = User::create([
            'name'                => 'Administrator Sistem',
            'email'               => 'admin@lapor.go.id',
            'phone'               => '081122334455',
            'role'                => 'admin',
            'password'            => Hash::make('adminpassword123'),
            'terms_accepted_at'   => $now,
            'terms_version'       => $termsVersion,
            'terms_accepted_role' => 'admin',
            'terms_accepted_ip'   => '127.0.0.1',
        ]);

        $officer = User::create([
            'name'                => 'Hendra Wijaya (Petugas)',
            'email'               => 'petugas@lapor.go.id',
            'phone'               => '081299887766',
            'role'                => 'officer',
            'password'            => Hash::make('petugaspassword123'),
            'terms_accepted_at'   => $now,
            'terms_version'       => $termsVersion,
            'terms_accepted_role' => 'officer',
            'terms_accepted_ip'   => '127.0.0.1',
        ]);

        $citizen = User::create([
            'name'                => 'Budi Santoso',
            'email'               => 'warga@gmail.com',
            'phone'               => '085712345678',
            'role'                => 'citizen',
            'password'            => Hash::make('wargapassword123'),
            'terms_accepted_at'   => $now,
            'terms_version'       => $termsVersion,
            'terms_accepted_role' => 'citizen',
            'terms_accepted_ip'   => '127.0.0.1',
        ]);

        $citizen2 = User::create([
            'name'                => 'Siti Rahmawati',
            'email'               => 'siti@gmail.com',
            'phone'               => '081345678901',
            'role'                => 'citizen',
            'password'            => Hash::make('password123'),
            'terms_accepted_at'   => $now,
            'terms_version'       => $termsVersion,
            'terms_accepted_role' => 'citizen',
            'terms_accepted_ip'   => '127.0.0.1',
        ]);

        foreach ([$admin, $officer, $citizen, $citizen2] as $seededUser) {
            $seededUser->termsAcceptances()->create([
                'role'          => $seededUser->role,
                'terms_version' => $termsVersion,
                'accepted_at'   => $now,
                'ip_address'    => '127.0.0.1',
                'user_agent'    => 'DatabaseSeeder',
            ]);
        }

        // 2. Kategori Masalah Lingkungan
        $cats = [
            [
                'name'        => 'Persampahan & Tumpukan Liar',
                'slug'        => 'persampahan-dan-tumpukan-liar',
                'description' => 'Penimbunan sampah ilegal, keterlambatan pengangkutan TPS, dan TPS liar di badan jalan.',
                'color_code'  => 'amber',
            ],
            [
                'name'        => 'Drainase & Saluran Banjir',
                'slug'        => 'drainase-dan-saluran-banjir',
                'description' => 'Saluran gorong-gorong mampet, sedimentasi lumpur parit, dan luapan air limbah rumah tangga.',
                'color_code'  => 'blue',
            ],
            [
                'name'        => 'Jalan Rusak & Fasilitas Fisik',
                'slug'        => 'jalan-rusak-dan-fasilitas-fisik',
                'description' => 'Lubang jalan raya membahayakan, trotoar ambles, dan kerusakan tutup selokan.',
                'color_code'  => 'emerald',
            ],
            [
                'name'        => 'Pencemaran Udara & Asap',
                'slug'        => 'pencemaran-udara-dan-asap',
                'description' => 'Pembakaran sampah terbuka, cerobong asap industri pekat, dan polusi gas menyengat.',
                'color_code'  => 'purple',
            ],
            [
                'name'        => 'Pencemaran Air & Limbah Cair',
                'slug'        => 'pencemaran-air-dan-limbah-cair',
                'description' => 'Pembuangan limbah kimia ke sungai, air sungai berbusa, dan perubahan warna air sumur warga.',
                'color_code'  => 'rose',
            ],
            [
                'name'        => 'Ruang Terbuka Hijau & Pohon Tumbang',
                'slug'        => 'ruang-terbuka-hijau-dan-pohon-tumbang',
                'description' => 'Dahan pohon rindang rawan roboh, perusakan taman kota, dan penyerobotan sempadan sungai.',
                'color_code'  => 'teal',
            ],
        ];

        $categoryModels = [];
        foreach ($cats as $c) {
            $categoryModels[$c['slug']] = Category::create($c);
        }

        // 3. Contoh Laporan Nyata Berkoordinat
        $r1 = Report::create([
            'ticket_number' => 'LP-20261101-92A1',
            'user_id'       => $citizen->id,
            'category_id'   => $categoryModels['persampahan-dan-tumpukan-liar']->id,
            'title'         => 'Tumpukan Sampah Liar Membusuk di Bahu Jalan Tebet Timur',
            'description'   => 'Sampah rumah tangga menumpuk hingga memakan separuh badan jalan dan mengeluarkan bau menyengat yang mengganggu pengguna jalan serta permukiman sekitar. Diperlukan armada truk pengangkut DLH secepatnya.',
            'address'       => 'Jl. Tebet Timur Dalam Raya No. 45, RT 04/RW 06, Tebet, Jakarta Selatan',
            'latitude'      => -6.23650000,
            'longitude'     => 106.85240000,
            'is_anonymous'  => false,
            'status'        => 'in_progress',
            'upvotes_count' => 8,
            'created_at'    => now()->subDays(2),
        ]);

        ReportTimeline::create([
            'report_id'   => $r1->id,
            'officer_id'  => $citizen->id,
            'status'      => 'pending',
            'notes'       => 'Laporan didaftarkan resmi oleh warga pelapor.',
            'created_at'  => now()->subDays(2),
        ]);

        ReportTimeline::create([
            'report_id'   => $r1->id,
            'officer_id'  => $officer->id,
            'status'      => 'in_progress',
            'notes'       => 'Laporan telah diverifikasi oleh Petugas ' . $officer->name . '. Regu kebersihan kecamatan telah dijadwalkan membawa 1 unit dump truck pengangkut sore ini.',
            'created_at'  => now()->subDay(),
        ]);

        $r2 = Report::create([
            'ticket_number' => 'LP-20261102-77F3',
            'user_id'       => $citizen2->id,
            'category_id'   => $categoryModels['drainase-dan-saluran-banjir']->id,
            'title'         => 'Saluran Drainase Tersumbat Lumpur Menyebabkan Genangan Air',
            'description'   => 'Gorong-gorong pembuangan air di perempatan tersumbat sampah plastik dan sedimen lumpur padat setebal 30 cm. Hujan intensitas sedang saja langsung menyebabkan luapan air setinggi mata kaki.',
            'address'       => 'Jl. Otista Raya No. 120, Jatinegara, Jakarta Timur',
            'latitude'      => -6.22910000,
            'longitude'     => 106.86610000,
            'is_anonymous'  => true,
            'status'        => 'resolved',
            'upvotes_count' => 14,
            'created_at'    => now()->subDays(4),
        ]);

        ReportTimeline::create([
            'report_id'   => $r2->id,
            'officer_id'  => $citizen2->id,
            'status'      => 'pending',
            'notes'       => 'Pengaduan didaftarkan secara online.',
            'created_at'  => now()->subDays(4),
        ]);

        ReportTimeline::create([
            'report_id'   => $r2->id,
            'officer_id'  => $officer->id,
            'status'      => 'in_progress',
            'notes'       => 'Petugas SDA lapangan diterjunkan untuk pengerukan lumpur saluran.',
            'created_at'  => now()->subDays(3),
        ]);

        ReportTimeline::create([
            'report_id'   => $r2->id,
            'officer_id'  => $officer->id,
            'status'      => 'resolved',
            'notes'       => 'Pengerukan sedimentasi sepanjang 50 meter telah selesai 100%. Aliran air kini kembali lancar normal dan tidak ada genangan tersisa.',
            'created_at'  => now()->subDay(),
        ]);

        $r3 = Report::create([
            'ticket_number' => 'LP-20261102-18B9',
            'user_id'       => $citizen->id,
            'category_id'   => $categoryModels['jalan-rusak-dan-fasilitas-fisik']->id,
            'title'         => 'Lubang Jalan Sedalam 15 cm Membahayakan Pengendara Motor',
            'description'   => 'Terdapat lubang aspal amblas dengan diameter sekitar 70 cm dan kedalaman 15 cm di jalur cepat. Sudah memakan korban pengendara motor terjatuh saat malam hari karena minimnya penerangan.',
            'address'       => 'Jl. Palmerah Barat No. 88, Palmerah, Jakarta Barat',
            'latitude'      => -6.20880000,
            'longitude'     => 106.79320000,
            'is_anonymous'  => false,
            'status'        => 'pending',
            'upvotes_count' => 5,
            'created_at'    => now()->subHours(6),
        ]);

        ReportTimeline::create([
            'report_id'   => $r3->id,
            'officer_id'  => $citizen->id,
            'status'      => 'pending',
            'notes'       => 'Pengaduan baru masuk ke sistem dan masuk antrean penelaahan petugas Bina Marga.',
            'created_at'  => now()->subHours(6),
        ]);
    }
}
