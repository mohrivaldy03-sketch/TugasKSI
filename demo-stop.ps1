# Hentikan server Laravel + tunnel Cloudflare yang dijalankan oleh demo-start.
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $root

Write-Host "Menghentikan web demo..." -ForegroundColor Yellow

# 1. Matikan proses yang mendengarkan port 8000 (server Laravel)
try {
    Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue |
        Select-Object -ExpandProperty OwningProcess -Unique |
        ForEach-Object { Stop-Process -Id $_ -Force -ErrorAction SilentlyContinue }
} catch { }

# 2. Matikan cloudflared
Get-Process cloudflared -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue

# 3. Hapus status sesi & URL terakhir
Remove-Item (Join-Path $root "storage\demo-session.json") -Force -ErrorAction SilentlyContinue
Remove-Item (Join-Path $root "storage\demo-url.txt") -Force -ErrorAction SilentlyContinue

Write-Host "Web demo sudah dihentikan. Link publik tidak aktif lagi." -ForegroundColor Green
Start-Sleep -Seconds 2
