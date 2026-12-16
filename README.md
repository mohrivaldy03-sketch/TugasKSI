
# Sistem Pengaduan Lingkungan Terpadu (Lapor Lingkungan)

Portal Pengawasan dan Penanganan Masalah Lingkungan Hidup berbasis web yang dikembangkan menggunakan framework **Laravel 11**, arsitektur **Role-Based Access Control (RBAC) 3 Tingkat**, pemetaan digital spasial interaktif **Leaflet.js**, serta palet desain modern institusional **Royal Blue** (`#1D4ED8`, `#2563EB`, `#0F172A`).

---

## 🏛️ Latar Belakang & Dasar Hukum
Sistem ini memfasilitasi peran serta masyarakat dalam menjaga kelestarian lingkungan dan keteraturan fasilitas umum sesuai dengan:
1. **Undang-Undang Republik Indonesia No. 32 Tahun 2009** tentang Perlindungan dan Pengelolaan Lingkungan Hidup.
2. **Undang-Undang Republik Indonesia No. 25 Tahun 2009** tentang Pelayanan Publik.

---

## 👥 Hak Akses 3 Peran (Role-Based Access Control)

| Peran | Deskripsi & Otoritas |
|---|---|
| **Role 1: Warga / Citizen** | Mengajukan laporan dengan GPS & foto bukti, opsi penyamaran nama publik (Anonim), memberikan dukungan (upvote) pada laporan warga lain, serta memantau riwayat pengaduan di *"Laporan Saya"*. |
| **Role 2: Petugas Lapangan** | Ruang kerja operasional: melihat kontak pelapor terverifikasi, verifikasi antrean masuk, memperbarui status pengerjaan (Sedang Ditangani / Selesai / Ditolak), menulis catatan lapangan, dan mengunggah foto bukti penyelesaian. |
| **Role 3: Administrator Sistem** | Manajemen tata kelola sistem: pendaftaran akun petugas pelaksana baru, rotasi peran pengguna (*role switch*), pengelolaan master kategori masalah, dan audit trail seluruh berkas laporan. |

> Akun awal untuk pengembangan dibuat oleh `database/seeders/DatabaseSeeder.php`. Kredensial tidak ditampilkan di antarmuka aplikasi.

---

## ✨ Fitur Unggulan

1. **Desain Modern Royal Blue**: Menggunakan Tailwind CSS CDN dengan palet biru institusional dan navy formal, typography *Plus Jakarta Sans*, tata letak profesional, serta bebas dari emoji kekanak-kanakan (menggunakan icon SVG murni).
2. **Pemetaan Digital Leaflet.js**:
   - Pemilih titik koordinat interaktif saat pengajuan laporan (dukungan deteksi lokasi GPS perangkat).
   - Pratinjau peta mini di beranda untuk persebaran titik pengaduan aktif.
   - Halaman **Peta Sebaran Penuh** (`/peta-sebaran`) dengan pewarnaan titik status (Kuning: Menunggu, Biru: Diproses, Hijau: Selesai, Merah: Ditolak).
3. **Privasi & Keamanan Pelapor**: Fitur samaran publik (*Anonymous Mode*), pelapor tetap terlindungi di hadapan umum namun kontak aslinya tetap dapat diakses oleh petugas operasional verifikator untuk konfirmasi teknis lapangan.
4. **Audit Trail & Garis Waktu**: Setiap perubahan status oleh petugas dicatat lengkap beserta nama petugas, waktu presisi, catatan tindak lanjut, dan dokumentasi foto hasil perbaikan fisik.
5. **Dukungan Warga (Upvote Prioritas)**: Warga dapat memberikan dukungan pada laporan di lingkungan mereka untuk meningkatkan urgensi penanganan.

---

## 🛠️ Persyaratan Sistem & Spesifikasi

- **PHP**: Versi 8.6+ (terisolasi pada PHP 8.6.0 khusus project `web KSI`, tanpa mengubah PHP global Laragon)
- **Database**: MySQL 8.0+ via Laragon (`lapor_lingkungan`)
- **Composer**: Versi 2.8+
- **Framework**: Laravel 13.x

---

## 🚀 Panduan Menjalankan Aplikasi di Laragon

### 1. Konfigurasi Database MySQL
Pastikan layanan MySQL di Laragon aktif. Database `lapor_lingkungan` telah dibuat dan diselaraskan:
- Host: `127.0.0.1`
- Port: `3306`
- Database: `lapor_lingkungan`
- Username: `root`
- Password: *(kosong)*

### 2. Jalankan Migrasi & Data Awal (Seeder)
Buka terminal di direktori proyek dan jalankan:
```bash
php artisan migrate:fresh --seed
```
Seluruh tabel pengguna, kategori lingkungan, laporan berkoordinat, dan garis waktu audit akan otomatis terisi.

### 3. Tautkan Direktori Penyimpanan Berkas Foto
```bash
php artisan storage:link
```

### 4. Menjalankan Server Pengembangan
Anda dapat mengakses aplikasi melalui dua cara:

**Cara A — Laravel Built-in Server (Direkomendasikan untuk uji coba):**
```bash
php artisan serve
```
Buka peramban pada alamat: [http://localhost:8000](http://localhost:8000)

**Cara B — Laragon VirtualHost / Apache:**
Buka peramban pada alamat: [http://web-ksi.test](http://web-ksi.test) atau [http://localhost/web%20KSI](http://localhost/web%20KSI)

---

## 🧪 Pengujian Otomatis (Feature Tests)

Untuk memverifikasi keandalan seluruh fungsi dan isolasi hak akses peran (RBAC), jalankan perintah pengujian:
```bash
php artisan test
```
Semua 9 pengujian (*Feature Tests*) mencakup verifikasi:
- Render halaman beranda dan pemetaan digital spasial publik.
- Alur masuk (*login*) dan pengalihan otomatis berdasarkan peran.
- Perlindungan hak akses (*RBAC isolation*) terhadap rute terlarang (Status HTTP 403 Forbidden).
- Alur pelaporan warga (termasuk unggah berkas dan mode anonim).
- Alur dukungan (*upvote*) warga.
- Alur kerja operasional petugas (*quick accept*, pembaharuan status, catatan, dan bukti selesai).
- Tata kelola master administrator (tambah petugas, ganti peran pengguna, kelola kategori).

---

## 📁 Struktur Direktori Utama Laravel

```
web KSI/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AdminController.php      # Manajemen pengguna, petugas, dan kategori
│   │   │   ├── AuthController.php       # Autentikasi 3 peran & registrasi warga
│   │   │   ├── HomeController.php       # Beranda publik, statistik, & filter laporan
│   │   │   ├── MapController.php        # Pemetaan spasial Leaflet GIS
│   │   │   ├── OfficerController.php    # Ruang kerja operasional petugas
│   │   │   └── ReportController.php     # Pengajuan laporan, detail, & upvote
│   │   └── Middleware/
│   │       └── CheckRole.php            # Penegakan isolasi hak akses peran (RBAC)
│   └── Models/
│       ├── Category.php
│       ├── Report.php
│       ├── ReportSupport.php
│       ├── ReportTimeline.php
│       └── User.php
├── database/
│   ├── migrations/                      # Skema tabel database MySQL
│   └── seeders/DatabaseSeeder.php       # Data awal akun peran & laporan contoh
├── public/
│   ├── css/style.css                    # Gaya visual Modern Royal Blue
│   └── index.php
├── resources/
│   └── views/
│       ├── admin/index.blade.php        # Panel Administrator
│       ├── auth/
│       │   ├── login.blade.php          # Halaman masuk warga
│       │   └── register.blade.php       # Pendaftaran warga
│       ├── home.blade.php               # Halaman utama & mini map
│       ├── layouts/app.blade.php        # Layout induk beranda & navigasi peran
│       ├── map/index.blade.php          # Peta sebaran spasial penuh
│       ├── officer/index.blade.php      # Ruang kerja petugas
│       └── reports/
│           ├── create.blade.php         # Formulir laporan GPS & foto
│           ├── my_reports.blade.php     # Dasbor laporan personal warga
│           └── show.blade.php           # Detail tiket & garis waktu audit
├── routes/web.php                       # Rute web terstruktur dengan proteksi peran
└── tests/Feature/PortalSystemTest.php   # Suite pengujian otomatis komprehensif
```
Nama	Email	Password	Role
Administrator Sistem	admin@lapor.go.id (mailto:admin@lapor.go.id)	adminpassword123	admin
Hendra Wijaya (Petugas)	petugas@lapor.go.id (mailto:petugas@lapor.go.id)	petugaspassword123	officer
Budi Santoso	warga@gmail.com (mailto:warga@gmail.com)	wargapassword123	citizen
Siti Rahmawati	siti@gmail.com (mailto:siti@gmail.com)	password123	citizen
test	test@gmail.com (mailto:test@gmail.com)	— (dibuat manual, tidak ada di seeder)	citizen


Keamanan yang sudah ada di proyek ini:
Autentikasi & Akses
- 3 portal login terpisah: warga /login, petugas /petugas/login, admin /admin-auth/login + validasi peran (salah portal = ditolak).
- Middleware role (CheckRole) & terms di semua route sensitif; pengecekan peran ganda di controller.
- Brute-force lockout per IP dan per akun: warga 5x/60s, petugas 5x/120s, admin 3x/300s.
- 2FA TOTP wajib untuk admin, secret & recovery code terenkripsi, anti-replay 60 detik, kode pemulihan sekali pakai, lockout 2FA 5x/3menit & recovery 3x/5menit.
- CAPTCHA Cloudflare Turnstile di 3 portal login, registrasi warga, dan form buat laporan; verifikasi token di server (siteverify, fail-closed), cek action & hostname opsional, token sekali pakai, widget mengikuti CSP ketat (tanpa bypass unsafe-inline).
Sesi
- Single active session (1 akun = 1 perangkat), sesi lama otomatis diputus.
- Idle timeout (default 15 menit, .env 60 menit) + heartbeat + modal peringatan.
- Regenerasi session ID saat login, invalidasi + regenerasi CSRF token saat logout, rotasi remember token.
- Cookie http_only, same_site=lax, SESSION_ENCRYPT=true.
Data
- Enkripsi at-rest: email, telepon, IP/UA sesi, IP persetujuan, deskripsi & alamat laporan, pesan klarifikasi, catatan timeline, log aktivitas.
- Blind index HMAC-SHA256 untuk pencarian email/telepon/IP (tanpa dekripsi).
- Field sensitif di $hidden; command db:encrypt-sensitive-data untuk migrasi data lama.
Audit & Privasi
- activity_logs: login sukses/gagal/lockout, logout, replaced session, idle timeout, 2FA, unmask — dengan severity; auto-prune 30 hari.
- audit_unmask_logs: buka identitas pelapor hanya admin, wajib alasan (min 10 karakter) + pernyataan tanggung jawab, tercatat permanen.
- Pelaporan anonim, identitas disamarkan, pesan klarifikasi hanya untuk pihak terkait.
- Persetujuan S&T tercatat per versi + IP + UA.
Lainnya
- CSRF Laravel default, validasi input, upload bukti dibatasi image (jpeg/png/webp, maks 5MB), strip_tags pesan (anti-XSS), escape Blade.
- Admin tidak bisa ubah role/hapus akunnya sendiri; kategori terpakai tidak bisa dihapus.
- APP_DEBUG=false, APP_KEY + BLIND_INDEX_KEY terpisah di .env.
- Ada test keamanan: PortalSystemTest, SessionManagementTest, TermsAndConditionsTest, OtpAndLoginSecurityTest, SecurityHeadersTest, TurnstileSecurityTest.
Belum ada (celah): paksa HTTPS/HSTS di server, verifikasi email (sudah via OTP), reset password, whitelist IP admin, kebijakan password masih minimal 6 karakter, LOG_LEVEL=debug.

KEAMANAN DATABASE
Fitur keamanan DB	Fungsi	Status
Enkripsi kolom sensitif (AES-256-CBC via APP_KEY)	Email, telepon, deskripsi & alamat laporan, catatan petugas, pesan, secret 2FA, IP/UA tersimpan sebagai ciphertext — bocor DB pun tidak terbaca	Sudah ada
Blind index (email_hash, phone_hash, ip_hash, HMAC-SHA256)	Login/pencarian tetap bisa tanpa mendekripsi seluruh tabel; hash tidak membocorkan isi asli	Sudah ada
Password hashing (Hash::make, bcrypt)	Password user tidak pernah disimpan sebagai teks biasa	Sudah ada
User DB least-privilege lapor_app	Hanya SELECT/INSERT/UPDATE/DELETE; aplikasi tidak bisa DROP/ALTER/GRANT walau disusupi	Baru ditambahkan
MySQL hanya localhost (bind-address=127.0.0.1, X Protocol dimatikan)	Database tidak bisa diakses dari perangkat lain di jaringan	Baru ditambahkan
Query parameterized (Eloquent/Query Builder, 0 raw SQL)	Menutup celah SQL Injection	Sudah ada
Backup terenkripsi (OpenSSL AES-256-CBC + PBKDF2 200.000 iterasi)	File cadangan tetap aman walau tersalin	Sudah ada (manual)
Audit trail (activity_logs, audit_unmask_logs, retensi 30 hari)	Merekam login, gagal login, logout, akses data identitas	Sudah ada
Integritas data (foreign key, unique email_hash, unique report_supports)	Mencegah duplikasi dan data yatim	Sudah ada
Proteksi file (APP_DEBUG=false, .env di-gitignore, .htaccess blokir .env/.sql/.enc)	Kredensial dan dump DB tidak bisa diunduh lewat web	Sudah ada
MySQL local_infile=OFF	Mencegah LOAD DATA LOCAL dipakai membaca file di server	Sudah ada