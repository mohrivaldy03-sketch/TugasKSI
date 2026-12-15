# Panduan Demo Publik (Cloudflare Tunnel)

Dokumen ini untuk menampilkan web ke dosen **tanpa hosting permanen**.
Web tetap berjalan di laptop ini, lalu dibagikan lewat link publik yang bisa
dibuka dari **jaringan mana pun** (beda Wi-Fi / beda provider tetap bisa).

---

## Sebelum demo (sekali saja)

1. Pastikan **Laragon** terpasang dan **MySQL** bisa jalan.
2. Pastikan `tools\cloudflared.exe` ada dan valid.
   - Cek dengan: `tools\cloudflared.exe --version`
   - Jika rusak/hilang, unduh ulang (lihat bagian bawah).
3. Pastikan `storage` sudah terhubung:
   ```
   php artisan storage:link
   ```
4. **Siapkan 2FA admin** (wajib untuk masuk portal admin):
   - Buka `storage\app\demo-2fa\admin-2fa-qr.png` (atau baca `BACA-INI.txt`).
   - Scan QR tersebut dengan **Google Authenticator / Microsoft Authenticator / Authy**.
   - Jangan bagikan file QR/secret itu ke siapa pun.
   - Kode pemulihan darurat juga ada di `BACA-INI.txt` (masing-masing berlaku 1x).

---

## Saat malam demo

1. Nyalakan laptop, buka **Laragon** → **Start All** (MySQL harus aktif).
2. Klik dua kali **`demo-start.bat`**.
3. Tunggu sampai muncul:
   ```
   WEB DEMO AKTIF
   Link publik : https://xxxx.trycloudflare.com
   ```
   Link otomatis tersalin ke clipboard dan disimpan di `storage\demo-url.txt`.
4. Tes dulu dari **HP pakai data seluler** (bukan Wi-Fi yang sama).
5. Kirim link tersebut ke dosen (WhatsApp/QR).

> Jangan tutup laptop, jangan biarkan sleep, dan **jangan jalankan ulang
> `demo-start.bat` saat sedang dinilai** — URL akan berubah.
> Jika link sempat gagal 10–20 detik, tunggu; tunnel biasanya menyambung ulang
> otomatis. Jangan langsung restart.

## Setelah selesai

Klik dua kali **`demo-stop.bat`**. Link publik langsung mati.

---

## Akun demo

Daftar email/password lengkap ada di file privat:

```
storage\app\demo-2fa\AKUN-DEMO.txt
```

File tersebut **tidak bisa diakses lewat web publik** dan sudah masuk `.gitignore`.

> Jangan login dengan **akun yang sama** di dua perangkat bersamaan.
> Fitur *single active session* akan mengeluarkan sesi yang lama.

---

## Kalau ada masalah

| Masalah | Solusi |
|---|---|
| "MySQL belum berjalan" | Buka Laragon → Start All, lalu ulangi |
| "cloudflared rusak" | Unduh ulang (lihat bawah) |
| Link tidak bisa dibuka dari HP | Coba hotspot HP untuk laptop; jaringan kampus kadang memblokir tunnel |
| Halaman tanpa CSS | Pastikan `php artisan config:cache` sudah dijalankan (trust proxy) |
| Sesi logout sendiri | `.env` sudah diset `SESSION_IDLE_TIMEOUT=3600` (60 menit) |
| Admin diminta setup 2FA | Scan QR di `storage\app\demo-2fa\`, lalu masukkan 6 digit kode |
| HP/aplikasi authenticator hilang | Pakai salah satu recovery code di `BACA-INI.txt` |

---

## Unduh ulang cloudflared (PowerShell)

```powershell
curl.exe -L -C - --retry 50 --retry-all-errors -o tools\cloudflared.exe "https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe"
tools\cloudflared.exe --version
```

---

## Catatan keamanan

- Saat tunnel aktif, web **bisa diakses publik**. Jangan biarkan `APP_DEBUG=true`.
  Saat ini `.env` sudah diset `APP_DEBUG=false` untuk demo.
- Folder `storage\app\demo-2fa\` berisi secret 2FA admin. **Jangan di-commit
  dan jangan dibagikan.** Folder ini sudah masuk `.gitignore`.
- Setelah demo selesai, jalankan `demo-stop.bat`.
- Akun demo tetap ada di database (tidak dihapus).
