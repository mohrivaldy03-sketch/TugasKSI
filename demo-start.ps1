# Jalankan demo: Laravel + Cloudflare Quick Tunnel
# Dibuat untuk kebutuhan demo ke dosen dari jaringan mana pun.

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $root

function Tulis($msg, $color = 'Cyan') { Write-Host $msg -ForegroundColor $color }
function Gagal($msg) {
    Write-Host ""
    Write-Host "[GAGAL] $msg" -ForegroundColor Red
    Write-Host ""
    Read-Host "Tekan Enter untuk menutup"
    exit 1
}

Tulis "=== Memulai Web Demo Lapor Lingkungan ==="

# 1. Cari PHP (prioritaskan PHP 8.6.0 khusus project web KSI)
$php86 = "D:\laragon\bin\php\php-8.6.0-Win32-vs18-x64\php.exe"
if (Test-Path $php86) {
    $php = $php86
} else {
    $php = (Get-Command php -ErrorAction SilentlyContinue).Source
}
if (-not $php) {
    $phpRoot = "D:\laragon\bin\php"
    if (Test-Path $phpRoot) {
        $kandidat = Get-ChildItem $phpRoot -Directory | Sort-Object Name -Descending
        foreach ($k in $kandidat) {
            $p = Join-Path $k.FullName "php.exe"
            if (Test-Path $p) { $php = $p; break }
        }
    }
}
if (-not $php) { Gagal "PHP tidak ditemukan. Buka Laragon lalu pastikan PHP terpasang." }
Tulis "PHP        : $php" 'Gray'

# 2. Cek MySQL
$mysqlUp = $false
try {
    $mysqlUp = Test-NetConnection -ComputerName 127.0.0.1 -Port 3306 -InformationLevel Quiet -WarningAction SilentlyContinue
} catch { $mysqlUp = $false }
if (-not $mysqlUp) {
    Gagal "MySQL belum berjalan. Buka Laragon, klik 'Start All', lalu jalankan file ini lagi."
}
Tulis "MySQL      : aktif (port 3306)" 'Gray'

# 3. Pastikan cloudflared valid
$cf = Join-Path $root "tools\cloudflared.exe"
if (-not (Test-Path $cf)) {
    Gagal "File tools\cloudflared.exe tidak ditemukan. Jalankan ulang proses setup cloudflared."
}
try {
    $null = & $cf --version 2>&1
    if ($LASTEXITCODE -ne 0) { throw "exit $LASTEXITCODE" }
} catch {
    Gagal "tools\cloudflared.exe rusak/tidak lengkap. Hapus file itu lalu unduh ulang."
}
Tulis "cloudflared: $(& $cf --version 2>&1)" 'Gray'

# 4. Bersihkan server lama di port 8000
try {
    Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue |
        Select-Object -ExpandProperty OwningProcess -Unique |
        ForEach-Object { Stop-Process -Id $_ -Force -ErrorAction SilentlyContinue }
} catch { }
Get-Process cloudflared -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue

# 5. Siapkan folder log
$logDir = Join-Path $root "storage\logs"
New-Item -ItemType Directory -Force -Path $logDir | Out-Null
$serveLog = Join-Path $logDir "demo-serve.log"
$serveErr = Join-Path $logDir "demo-serve.err.log"
$tunnelLog = Join-Path $logDir "demo-tunnel.log"
$tunnelErr = Join-Path $logDir "demo-tunnel.err.log"
Remove-Item $serveLog, $serveErr, $tunnelLog, $tunnelErr -Force -ErrorAction SilentlyContinue

# 6. Segarkan cache konfigurasi agar .env terbaru terpakai
Tulis "Menyegarkan cache konfigurasi..." 'Yellow'
try {
    & $php artisan config:cache | Out-Null
    if ($LASTEXITCODE -ne 0) { throw "exit $LASTEXITCODE" }
} catch {
    Gagal "Gagal menjalankan php artisan config:cache. Cek .env / izin folder bootstrap\cache."
}

# 7. Jalankan Laravel
Tulis "Menjalankan server Laravel..." 'Yellow'
$serve = Start-Process -FilePath $php `
    -ArgumentList @("artisan", "serve", "--host=127.0.0.1", "--port=8000") `
    -WorkingDirectory $root -WindowStyle Hidden -PassThru `
    -RedirectStandardOutput $serveLog -RedirectStandardError $serveErr

$siap = $false
for ($i = 0; $i -lt 40; $i++) {
    try {
        $r = Invoke-WebRequest -Uri "http://127.0.0.1:8000/up" -UseBasicParsing -TimeoutSec 2
        if ($r.StatusCode -eq 200) { $siap = $true; break }
    } catch { }
    Start-Sleep -Milliseconds 500
}
if (-not $siap) { Gagal "Server Laravel gagal start. Lihat storage\logs\demo-serve.err.log" }
Tulis "Server Laravel : http://127.0.0.1:8000 (OK)" 'Gray'

# 8. Jalankan tunnel
Tulis "Membuka tunnel Cloudflare..." 'Yellow'
$tunnel = Start-Process -FilePath $cf `
    -ArgumentList @("tunnel", "--url", "http://127.0.0.1:8000", "--no-autoupdate", "--protocol", "http2", "--edge-ip-version", "4") `
    -WorkingDirectory $root -WindowStyle Hidden -PassThru `
    -RedirectStandardOutput $tunnelLog -RedirectStandardError $tunnelErr

# 9. Ambil URL publik (bisa muncul di stdout atau stderr)
$url = $null
for ($i = 0; $i -lt 90; $i++) {
    foreach ($f in @($tunnelLog, $tunnelErr)) {
        if (Test-Path $f) {
            $m = Select-String -Path $f -Pattern "https://[a-zA-Z0-9-]+\.trycloudflare\.com" -AllMatches -ErrorAction SilentlyContinue | Select-Object -First 1
            if ($m) { $url = $m.Matches[0].Value; break }
        }
    }
    if ($url) { break }
    Start-Sleep -Milliseconds 1000
}
if (-not $url) {
    Gagal "URL tunnel tidak terdeteksi. Lihat storage\logs\demo-tunnel.err.log. Jika ada '429', tunggu 2-5 menit lalu jalankan lagi (jangan spam)."
}

# 10. Simpan status & salin link
$state = [ordered]@{
    serve_pid   = $serve.Id
    tunnel_pid  = $tunnel.Id
    url         = $url
    started_at  = (Get-Date).ToString("s")
}
$state | ConvertTo-Json | Set-Content -Path (Join-Path $root "storage\demo-session.json") -Encoding UTF8
Set-Content -Path (Join-Path $root "storage\demo-url.txt") -Value $url -Encoding ASCII
Set-Clipboard -Value $url -ErrorAction SilentlyContinue

Write-Host ""
Write-Host "==================================================" -ForegroundColor Green
Write-Host "  WEB DEMO AKTIF" -ForegroundColor Green
Write-Host "==================================================" -ForegroundColor Green
Write-Host "  Link publik : $url" -ForegroundColor Yellow
Write-Host "  Link sudah otomatis tersalin ke clipboard." -ForegroundColor Gray
Write-Host ""
Write-Host "  - Jangan tutup laptop / biarkan sleep." -ForegroundColor Gray
Write-Host "  - Jangan jalankan ulang script ini saat sedang dinilai" -ForegroundColor Gray
Write-Host "    (URL akan berubah)." -ForegroundColor Gray
Write-Host "  - Login admin butuh kode 2FA dari Google Authenticator." -ForegroundColor Gray
Write-Host "    QR/secret ada di: storage\app\demo-2fa\" -ForegroundColor Gray
Write-Host "  - Jangan login akun yang sama di 2 perangkat" -ForegroundColor Gray
Write-Host "    (fitur single-session akan mengeluarkan sesi lama)." -ForegroundColor Gray
Write-Host "  - URL juga disimpan di: storage\demo-url.txt" -ForegroundColor Gray
Write-Host "  - Untuk menghentikan: jalankan demo-stop.bat" -ForegroundColor Gray
Write-Host "==================================================" -ForegroundColor Green
Write-Host ""
Read-Host "Tekan Enter untuk menutup jendela ini (web tetap berjalan)"
