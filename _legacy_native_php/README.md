# Sistem Pengaduan Lingkungan Terpadu (Portal Lapor Lingkungan)

Portal digital pelayanan publik berbasis web untuk memfasilitasi pelaporan kerusakan fasilitas umum, timbunan sampah liar, saluran drainase tersumbat, dan pencemaran lingkungan hidup. Dibangun dengan tema **Modern Royal Blue**, bersih, berwibawa, serta pemisahan tugas 3 peran (*Role-Based Access Control*) yang tegas dan akuntabel.

---

## 🎨 Karakteristik Tampilan & Desain Modern Blue

1. **Tema Warna Royal Blue & Deep Navy:**
   - Menggunakan warna biru utama yang segar dan profesional (`#2563EB`, `#1D4ED8`) berpadu dengan aksen slate navy gelap (`#0F172A`).
   - Latar belakang modern dengan aksen gradasi halus (*mesh gradient*) dan pola grid teknologi.
   - Kartu-kartu laporan berpenampilan modern (`rounded-2xl`, *soft shadow elevation*, dan *smooth hover effect*).
   - **Bebas dari emoji tidak resmi**: Seluruh ikonografi menggunakan SVG garis presisi (*Lucide / Heroicons*).

---

## 👥 Pemisahan Tegas 3 Peran (Role-Based Access Control)

Sistem ini membagi pengguna ke dalam 3 wilayah kerja yang berbeda fungsi dan hak akses:

```
[ Pengguna Sistem ]
       │
       ├── 1. WARGA / MASYARAKAT (Pelapor)
       │      ├── Melihat Beranda Publik, Feed Laporan, & Peta Sebaran
       │      ├── Mengajukan Pengaduan Resmi (Dilengkapi Titik GPS & Foto)
       │      ├── Memantau Progres Laporan Milik Sendiri (my_reports.php)
       │      └── Mendukung / Upvote Laporan Warga Sekitar
       │
       ├── 2. PETUGAS LAPANGAN (Eksekusi Operasional)
       │      ├── Ruang Kerja Petugas Khusus (officer.php)
       │      ├── Verifikasi Lapangan (Dapat Melihat Kontak & Nama Asli Pelapor Anonim)
       │      ├── Ubah Status Penanganan: Menunggu ➔ Sedang Ditangani ➔ Selesai / Ditolak
       │      └── Unggah Catatan Resmi Petugas & Foto Bukti Hasil Pengerjaan Fisik
       │
       └── 3. ADMINISTRATOR (Tata Kelola Pengguna & Sistem)
              ├── Panel Manajemen Administrator Khusus (admin.php)
              ├── Kelola Seluruh Pengguna (Promote/Demote Role, Hapus User)
              ├── Form Pendaftaran Akun Petugas Lapangan Baru
              ├── Manajemen Master Kategori Bidang Pengaduan
              └── Audit Seluruh Rekap Data Pengaduan & Statistik Sistem
```

---

## 🔑 Akun Uji Coba Cepat (3 Peran)

Halaman **Login** telah dilengkapi tombol sekali klik untuk mengisi data uji coba masing-masing peran:

| Peran | Email | Kata Sandi | Halaman Khusus | Fungsi Utama |
|---|---|---|---|---|
| **Role 1: Warga** | `warga@gmail.com` | `wargapassword123` | `my_reports.php` & `create_report.php` | Melaporkan masalah lingkungan & pantau progres |
| **Role 2: Petugas** | `petugas@lapor.go.id` | `petugaspassword123` | `officer.php` | Validasi & eksekusi pengerjaan lapangan |
| **Role 3: Admin** | `admin@lapor.go.id` | `adminpassword123` | `admin.php` | Atur akun user, tambah petugas, kelola kategori |

*Catatan: Sistem menerapkan proteksi HTTP 403 Forbidden otomatis jika seorang Warga mencoba masuk ke halaman Petugas/Admin, atau Petugas mencoba masuk ke halaman Admin.*

---

## 🚀 Cara Menjalankan Aplikasi

### Opsi 1: Menggunakan Laragon (Direkomendasikan)
1. Buka aplikasi **Laragon**.
2. Klik tombol **Start All** (Apache & MySQL).
3. Buka peramban di alamat:
   - `http://localhost/web%20KSI/` atau `http://web-ksi.test/`

### Opsi 2: Menggunakan PHP Server
Jalankan di terminal direktori proyek:
```bash
php -S localhost:8000
```
Lalu buka peramban di `http://localhost:8000`.

---

## 🗄️ Struktur Berkas Proyek

```
web KSI/
├── config/
│   ├── database.php        # Konfigurasi PDO MySQL
│   └── helper.php          # Keamanan (CSRF, XSS filter, autentikasi, status meta)
├── database/
│   └── schema.sql          # Skema basis data SQL
├── assets/
│   └── css/style.css       # Styling tema Modern Royal Blue
├── includes/
│   ├── header.php          # Header navigasi dinamis sesuai peran
│   └── footer.php          # Footer institusi berlandaskan hukum
├── uploads/
│   └── reports/            # Direktori penyimpanan foto bukti
├── index.php               # Beranda publik (Metrik, Feed Laporan, Mini Map)
├── login.php               # Masuk akun (Switcher instan 3 role)
├── register.php            # Pendaftaran akun warga baru
├── logout.php              # Keluar sesi akun aman
├── create_report.php       # Form lapor warga (GPS picker & foto)
├── report_detail.php       # Detail tiket, garis waktu & panel aksi
├── my_reports.php          # Panel pantau warga (Role 1)
├── officer.php             # Ruang kerja & eksekusi petugas (Role 2)
├── admin.php               # Panel manajemen admin & user (Role 3)
├── map.php                 # Peta sebaran spasial interaktif Leaflet
├── setup.php               # Skrip inisialisasi & seeder database
└── README.md
```
