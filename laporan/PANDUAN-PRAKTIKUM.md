# PANDUAN PRAKTIKUM PENTESTING
## Pengujian Keamanan Jaringan Lokal (Kali Linux, Nmap, Wireshark, OWASP ZAP)

| Item | Keterangan |
|---|---|
| Nama | Moh Rivaldy |
| NIM | 246250090 |
| Kelas | RPL 2 |
| Mata Kuliah | Keamanan Sistem Informasi |
| Studi Kasus | Pengujian Keamanan Jaringan Lokal |
| Tools | Kali Linux (VirtualBox), Nmap, Wireshark, OWASP Juice Shop, OWASP ZAP |
| Output akhir | Laporan praktikum (.docx) |

> Panduan ini dijalankan **oleh Anda di dalam Kali Linux**. Semua bukti (screenshot + output teks) disimpan ke folder `laporan\`, lalu laporan disusun dari bukti asli tersebut.
>
> **PENTING:** Jangan mengubah setelan keamanan Windows (Memory Integrity, Hyper-V, Defender, Firewall) saat mengikuti panduan ini. Kalau VM gagal menyala, lihat bagian 6 (Troubleshooting) dan laporkan error-nya.

---

## Daftar Isi

1. [Persiapan](#1-persiapan)
2. [Praktikum 1 — Identifikasi Alamat IP](#2-praktikum-1--identifikasi-alamat-ip)
3. [Praktikum 2 — Pemindaian Localhost dengan Nmap](#3-praktikum-2--pemindaian-localhost-dengan-nmap)
4. [Praktikum 3 — Identifikasi Layanan dan Versi](#4-praktikum-3--identifikasi-layanan-dan-versi)
5. [Praktikum 4 — Analisis Paket dengan Wireshark](#5-praktikum-4--analisis-paket-dengan-wireshark)
6. [Praktikum 5 — Uji Keamanan Web (Juice Shop + ZAP)](#6-praktikum-5--uji-keamanan-web-juice-shop--zap)
7. [Checklist Bukti](#7-checklist-bukti)
8. [Troubleshooting](#8-troubleshooting)
9. [Catatan Keamanan](#9-catatan-keamanan)

---

## 1. Persiapan

**Estimasi waktu:** 15 menit

### 1.1 Kondisi awal (sudah diverifikasi)

| Item | Status |
|---|---|
| VirtualBox | Terpasang (versi 7.2.22) |
| File Kali | `Downloads\kali-linux-2026.3-virtualbox-amd64.7z` (3,61 GB) — **belum diekstrak** |
| WinRAR | Terpasang di `C:\Program Files\WinRAR` |
| RAM | Total 7,38 GB — sisa sekitar 0,84 GB |
| Disk D: | ± 266 GB kosong (cukup) |

### 1.2 Langkah

- [ ] **Tutup aplikasi berat** (Chrome, VS Code, aplikasi VM lain). RAM host tersisa sedikit; ini hanya agar Kali tidak lambat, bukan mengubah sistem.
- [ ] Buka **WinRAR**, ekstrak `Downloads\kali-linux-2026.3-virtualbox-amd64.7z` ke `D:\VM\`.
      Hasil: `D:\VM\kali-linux-2026.3-virtualbox-amd64\`
      (berisi `kali-linux-2026.3-virtualbox-amd64.vbox` dan `.vdi`)
- [ ] Masuk folder tersebut, **dobel-klik file `.vbox`** → VirtualBox terbuka dengan VM Kali terdaftar.
- [ ] Klik **Start** (Normal Start) → tunggu sampai muncul layar login Kali.
- [ ] Login: username **`kali`**, password **`kali`**.
- [ ] Buka **Terminal** (ikon di taskbar atau menu).
- [ ] **Screenshot 1**: jendela VirtualBox + desktop Kali yang sudah login.
      Simpan sebagai `laporan\bukti\01_virtualbox.png`

### 1.3 Buat folder kerja di dalam Kali (opsional, memudahkan transfer)

```bash
mkdir -p ~/praktikum
cd ~/praktikum
```

Semua file output (`txt`, `pcapng`, `html`) disimpan di sini.

> Cara memindahkan file dari Kali ke Windows: gunakan **Devices → Shared Folders** (Guest Additions sudah ada di image Kali), atau paling mudah: **copy-paste isi terminal ke Notepad** lalu simpan di `laporan\data\`.

---

## 2. Praktikum 1 — Identifikasi Alamat IP

**Tujuan:** mengetahui alamat IP komputer (VM Kali) yang digunakan.

### Perintah

```bash
ip addr
```

### Cara membaca hasil

| Yang dicari | Contoh pada VM VirtualBox (NAT) | Keterangan |
|---|---|---|
| Nama interface | `eth0` atau `enp0s3` | kartu jaringan utama |
| Alamat IP | `10.0.2.15/24` | IP yang didapat dari DHCP VirtualBox NAT |
| Alamat MAC | `08:00:27:xx:xx:xx` | alamat fisik adapter |
| Interface loopback | `lo` → `127.0.0.1/8` | localhost, dipakai pada Praktikum 2 |

### Bukti yang diambil

- [ ] **Screenshot 2**: output lengkap `ip addr` → `laporan\bukti\02_ip_addr.png`
- [ ] Catat hasilnya ke `laporan\data\ip_addr.txt` (copy-paste output), atau tulis manual di kertas lalu isi ke tabel laporan.

### Catatan

- IP `10.0.2.15` adalah **normal** untuk mode jaringan NAT VirtualBox (gateway `10.0.2.2`, DNS `10.0.2.3`).
- Kalau `eth0` tidak punya IP, jalankan: `sudo dhclient eth0`

---

## 3. Praktikum 2 — Pemindaian Localhost dengan Nmap

**Tujuan:** mengetahui port yang terbuka pada komputer sendiri.

### 3.1 (Opsional, disarankan) Nyalakan layanan uji

Agar hasil pemindaian tidak kosong, aktifkan dua layanan lokal:

```bash
# Terminal 1 - layanan SSH (port 22)
sudo systemctl start ssh

# Terminal 1 - layanan web sederhana (port 8000)
cd /tmp
python3 -m http.server 8000
```

Biarkan Terminal 1 tetap berjalan, lalu buka **Terminal baru** untuk pemindaian.

### 3.2 Perintah

```bash
sudo nmap 127.0.0.1
```

### Cara membaca hasil

| Kolom | Arti |
|---|---|
| `PORT` | nomor port dan protokol (mis. `22/tcp`) |
| `STATE` | `open` = terbuka, `closed` = tertutup, `filtered` = terhalang firewall |
| `SERVICE` | layanan yang umum berjalan pada port tersebut |

### Bukti yang diambil

- [ ] **Screenshot 3**: output `nmap 127.0.0.1` → `laporan\bukti\03_nmap.png`
- [ ] Simpan output teks:
      ```bash
      sudo nmap 127.0.0.1 -oN ~/praktikum/nmap_localhost.txt
      ```

---

## 4. Praktikum 3 — Identifikasi Layanan dan Versi

**Tujuan:** mengetahui layanan dan versi service yang berjalan pada komputer sendiri.

### Perintah

```bash
sudo nmap -sV 127.0.0.1
```

Keterangan: `-sV` = *service/version detection*, Nmap mengirim probe untuk mengenali jenis dan versi layanan.

### Bukti yang diambil

- [ ] **Screenshot 4**: output `nmap -sV 127.0.0.1` → `laporan\bukti\04_nmap_sv.png`
- [ ] Simpan output teks:
      ```bash
      sudo nmap -sV 127.0.0.1 -oN ~/praktikum/nmap_sv.txt
      ```

### Data yang perlu dicatat (untuk tabel laporan)

| No | Port | State | Service | Versi |
|---|---|---|---|---|
| 1 | | | | |
| 2 | | | | |

---

## 5. Praktikum 4 — Analisis Paket dengan Wireshark

**Tujuan:** memahami proses pemindaian jaringan dan menganalisis komunikasi data (TCP, UDP, DNS, ICMP).

### 5.1 Buka Wireshark

```bash
sudo wireshark
```

(Dari menu: **Web Application Analysis** / **Network** → Wireshark. Wajib `sudo` agar bisa menangkap paket.)

### 5.2 Mulai capture

- [ ] Pilih interface **`eth0`** (atau `enp0s3`) → klik tombol biru **Start capture**.

### 5.3 Bangkitkan trafik

Buka **terminal lain** dan jalankan:

```bash
ping -c 4 8.8.8.8          # trafik ICMP
dig google.com             # trafik DNS
curl http://neverssl.com   # trafik HTTP/TCP
```

Jika `dig` tidak ditemukan: `sudo apt install -y dnsutils`

### 5.4 Analisis

- [ ] Hentikan capture (ikon merah **Stop**).
- [ ] Terapkan filter satu per satu di kolom *Display Filter*, lalu amati paketnya:

| Filter | Yang diamati |
|---|---|
| `dns` | query & response DNS ke `google.com` |
| `icmp` | echo request/reply dari `ping` |
| `tcp` | handshake TCP (`SYN`, `SYN-ACK`, `ACK`) pada `curl` |

- [ ] **Screenshot 5**: jendela Wireshark (packet list + detail + bytes) → `laporan\bukti\05_wireshark.png`
      Sebaiknya ambil 2–3 screenshot: filter `dns`, `icmp`, dan `tcp`.

### 5.5 Simpan file capture (opsional)

**File → Save As** → simpan `~/praktikum/praktikum.pcapng`

### Data yang perlu dicatat (untuk tabel laporan)

| No | Protokol | Jumlah Paket | Source → Destination | Keterangan |
|---|---|---|---|---|
| 1 | DNS | | | |
| 2 | ICMP | | | |
| 3 | TCP | | | |

---

## 6. Praktikum 5 — Uji Keamanan Web (Juice Shop + ZAP)

**Tujuan:** menguji keamanan aplikasi web OWASP Juice Shop menggunakan OWASP ZAP.

**Estimasi waktu:** 20–40 menit (termasuk unduh Docker image ± 1 GB)

### 6.1 Install Docker dan jalankan Juice Shop

```bash
sudo apt update
sudo apt install -y docker.io
sudo systemctl enable --now docker

# unduh dan jalankan Juice Shop (port 3000)
sudo docker run -d --name juice-shop -p 3000:3000 bkimminich/juice-shop

# cek container berjalan
sudo docker ps
```

Tunggu 30–60 detik sampai aplikasi siap.

### 6.2 Buka Juice Shop

- [ ] Buka **Firefox** di Kali → akses `http://localhost:3000`
- [ ] **Screenshot 6**: halaman utama Juice Shop → `laporan\bukti\06_juiceshop.png`

> Jika halaman belum terbuka: `sudo docker logs juice-shop` untuk melihat progres, lalu tunggu lagi.

### 6.3 Jalankan OWASP ZAP

Dari menu Kali: **Web Application Analysis → OWASP ZAP**, atau di terminal:

```bash
zaproxy
```

Jika `zaproxy` tidak ditemukan: `sudo apt install -y zaproxy`

### 6.4 Automated Scan

1. Pada panel **Quick Start** klik **Automated Scan**.
2. Isi **URL to attack**: `http://localhost:3000`
3. (Opsional) centang *Use traditional spider*, lalu klik **Attack**.
4. Proses berjalan: **Spider** dulu, kemudian **Active Scan**. Tunggu sampai progress 100%.
   - [ ] **Screenshot 7**: proses scan berjalan (progress bar / tab Spider & Active Scan) → `laporan\bukti\07_zap_scan.png`

### 6.5 Ambil hasil temuan

1. Buka tab **Alerts** (atau panel kanan bawah).
2. Amati daftar temuan beserta tingkat risikonya (High / Medium / Low / Informational).
3. - [ ] **Screenshot 8**: daftar Alerts → `laporan\bukti\08_zap_alerts.png`
   - [ ] Screenshot tambahan: klik salah satu alert untuk melihat detail (URL, parameter, bukti, solusi) → `laporan\bukti\09_zap_alert_detail.png`

### 6.6 Ekspor laporan ZAP

**Report → Generate HTML Report** → simpan ke `~/praktikum/zap_report.html`
(Pilihan lain: Generate Report → format `HTML` atau `PDF`.)

Lalu salin ke folder Windows `laporan\data\` (via Shared Folder, atau buka di Firefox lalu Save Page).

### 6.7 Data yang perlu dicatat (untuk tabel laporan)

| No | Nama Kerentanan | Risk | URL / Parameter | Deskripsi Singkat | Rekomendasi |
|---|---|---|---|---|---|
| 1 | | | | | |
| 2 | | | | | |
| 3 | | | | | |

### 6.8 Jika scan terlalu berat / lambat

Gunakan mode cepat lewat terminal (tetap ZAP, hanya tanpa GUI):

```bash
zaproxy -cmd -quickurl http://localhost:3000 -quickout ~/praktikum/zap_report.html
```

Setelah selesai, buka `zap_report.html` di Firefox untuk melihat daftar alert, lalu screenshot bagian Alert Summary.

---

## 7. Checklist Bukti

Simpan semua screenshot di: `D:\laragon\www\ALL-TUGASS\WEB-PROJECT\web KSI\laporan\bukti\`

| No | Nama File | Isi Bukti | Status |
|---|---|---|---|
| 1 | `01_virtualbox.png` | Kali berjalan di VirtualBox + desktop | [ ] |
| 2 | `02_ip_addr.png` | Output `ip addr` (IP + MAC) | [ ] |
| 3 | `03_nmap.png` | Output `sudo nmap 127.0.0.1` | [ ] |
| 4 | `04_nmap_sv.png` | Output `sudo nmap -sV 127.0.0.1` | [ ] |
| 5 | `05_wireshark.png` | Capture Wireshark (filter dns/icmp/tcp) | [ ] |
| 6 | `06_juiceshop.png` | Juice Shop terbuka di `localhost:3000` | [ ] |
| 7 | `07_zap_scan.png` | Proses scan ZAP | [ ] |
| 8 | `08_zap_alerts.png` | Daftar Alerts ZAP | [ ] |
| 9 | `09_zap_alert_detail.png` | Detail satu alert (opsional, memperkuat analisis) | [ ] |

**Data teks** (sangat membantu pengisian tabel laporan) → simpan di `laporan\data\`:

| Nama File | Isi |
|---|---|
| `ip_addr.txt` | copy-paste output `ip addr` |
| `nmap_localhost.txt` | copy-paste / hasil `-oN` dari `nmap 127.0.0.1` |
| `nmap_sv.txt` | copy-paste / hasil `-oN` dari `nmap -sV 127.0.0.1` |
| `zap_report.html` | ekspor laporan ZAP |
| `praktikum.pcapng` | file capture Wireshark (opsional) |

Setelah semua terisi, sampaikan: **"bukti sudah siap"** → laporan `.docx` akan disusun dari data tersebut.

---

## 8. Troubleshooting

| Gejala | Kemungkinan Penyebab | Solusi |
|---|---|---|
| Start VM gagal, `VT-x is not available` / `VERR_VMX_NO_VMX` / error WHPX | Virtualisasi dipakai Hyper-V / Memory Integrity | **Jangan ubah setelan Windows.** Screenshot error-nya dan laporkan untuk diputuskan bersama |
| `Kernel driver not installed (rc=-1908)` | Driver VirtualBox belum aktif | Screenshot error, laporkan (biasanya perlu repair instalasi VirtualBox) |
| Layar Kali hitam terus / lambat | RAM host menipis | Tutup aplikasi lain, stop VM, start ulang (alokasi RAM VM 2048 MB) |
| Login ditolak | Kredensial default image | Username `kali`, password `kali` (huruf kecil semua) |
| `ip addr` tidak menampilkan IP | DHCP belum berjalan | `sudo dhclient eth0` atau `sudo ip link set eth0 up` |
| `nmap` menampilkan semua port `closed`/`filtered` | Tidak ada layanan aktif | Jalankan layanan uji pada 3.1 (`ssh`, `python3 -m http.server 8000`) |
| `nmap: command not found` | Paket belum ada | `sudo apt install -y nmap` |
| Wireshark tidak menampilkan interface | Belum jalan sebagai root | Jalankan `sudo wireshark`, atau `sudo usermod -aG wireshark $USER` lalu logout-login |
| `dig: command not found` | Paket dnsutils belum ada | `sudo apt install -y dnsutils` |
| `docker: command not found` | Docker belum terpasang | Ulangi 6.1 (`sudo apt install -y docker.io`) |
| `Cannot connect to the Docker daemon` | Service belum aktif | `sudo systemctl start docker` |
| Halaman `localhost:3000` tidak terbuka | Container belum siap | Tunggu 30–60 detik, cek `sudo docker ps`, lihat `sudo docker logs juice-shop` |
| Port 3000 sudah dipakai | Container lama masih jalan | `sudo docker rm -f juice-shop` lalu ulangi `docker run` |
| `zaproxy` tidak ditemukan | Paket ZAP belum ada | `sudo apt install -y zaproxy` |
| ZAP sangat lambat / kehabisan memori | RAM VM terbatas | Pakai mode CLI pada 6.8 |
| ZAP tidak menemukan alert | Spider belum menjelajah / target belum siap | Pastikan Juice Shop terbuka di browser dulu, ulangi Automated Scan |
| Docker image gagal diunduh | Jaringan VM bermasalah | Cek `ping -c 3 8.8.8.8`; pastikan adapter VM = NAT; ulangi `docker run` |

---

## 9. Catatan Keamanan

1. **Semua pengujian hanya pada `127.0.0.1` dan `localhost:3000`** — yaitu komputer/VM sendiri. Tidak menyerang sistem orang lain (sesuai etika pentesting pada materi: wajib ada izin dan ruang lingkup).
2. Jangan mengubah setelan keamanan Windows (Memory Integrity, Hyper-V, Defender, Firewall, registry, boot config) untuk keperluan praktikum ini.
3. Semua perubahan hanya terjadi di dalam VM Kali dan folder `laporan\`.
4. Bukti laporan harus berasal dari pekerjaan nyata: **tidak boleh** screenshot buatan, ilustrasi, atau data karangan.
5. Jika Docker gagal total, alternatif resmi: jalankan Juice Shop dengan Node.js di dalam Kali (`node --version` minimal 18), atau laporkan kendalanya agar metode dicatat apa adanya di bagian Analisis.

---

*Panduan ini bagian dari pengerjaan Tugas Praktikum Pentesting — Keamanan Sistem Informasi.*
