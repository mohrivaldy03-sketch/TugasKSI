<?php
/**
 * Fungsi Bantuan & Keamanan
 * Sistem Pengaduan Lingkungan Terpadu
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Menghasilkan URL absolut web yang aman
 */
function baseUrl(string $path = ''): string {
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
    $relative = str_replace($docRoot, '', $appRoot);
    $cleanBase = '/' . trim($relative, '/');
    if ($cleanBase === '/') {
        $cleanBase = '';
    }
    return $cleanBase . '/' . ltrim($path, '/');
}

/**
 * Sanitasi output teks untuk mencegah XSS
 */
function e(?string $text): string {
    return htmlspecialchars((string)($text ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Pemeriksaan Autentikasi Pengguna
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function getCurrentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id'    => $_SESSION['user_id'],
        'name'  => $_SESSION['user_name'] ?? 'Pengguna',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['user_role'] ?? 'citizen',
    ];
}

function isOfficer(): bool {
    $role = $_SESSION['user_role'] ?? '';
    return $role === 'officer' || $role === 'admin';
}

function isAdmin(): bool {
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

function requireLogin(?string $redirectTo = null): void {
    if (!isLoggedIn()) {
        $target = $redirectTo ?? $_SERVER['REQUEST_URI'] ?? baseUrl('index.php');
        $_SESSION['flash'] = [
            'type'    => 'warning',
            'message' => 'Silakan masuk ke akun Anda terlebih dahulu untuk mengakses layanan ini.'
        ];
        header('Location: ' . baseUrl('login.php?redirect=' . urlencode($target)));
        exit;
    }
}

function requireRole(array $allowedRoles): void {
    requireLogin();
    $role = $_SESSION['user_role'] ?? 'citizen';
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        die('Akses ditolak. Anda tidak memiliki izin untuk mengakses area khusus ini.');
    }
}

/**
 * CSRF Protection
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrf(?string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

/**
 * Flash Notification Messages
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message
    ];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format Tanggal Indonesia Baku
 */
function formatDateIndo(?string $dateTimeStr, bool $withTime = true): string {
    if (!$dateTimeStr) return '-';
    $timestamp = strtotime($dateTimeStr);
    if (!$timestamp) return '-';

    $months = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $d = date('j', $timestamp);
    $m = $months[(int)date('n', $timestamp)];
    $y = date('Y', $timestamp);
    
    $datePart = "{$d} {$m} {$y}";
    if ($withTime) {
        $timePart = date('H:i', $timestamp) . ' WIB';
        return "{$datePart}, {$timePart}";
    }
    return $datePart;
}

/**
 * Status Badge Metadata dengan aksen Modern Blue & Semantics
 */
function getStatusMeta(string $status): array {
    switch ($status) {
        case 'pending':
            return [
                'label'   => 'Menunggu Verifikasi',
                'class'   => 'bg-amber-50 text-amber-800 border-amber-200',
                'dot'     => 'bg-amber-500',
                'badge'   => 'text-amber-700 bg-amber-100/60'
            ];
        case 'in_progress':
            return [
                'label'   => 'Sedang Ditindaklanjuti',
                'class'   => 'bg-blue-50 text-blue-800 border-blue-200',
                'dot'     => 'bg-blue-600',
                'badge'   => 'text-blue-700 bg-blue-100/60'
            ];
        case 'resolved':
            return [
                'label'   => 'Selesai Ditangani',
                'class'   => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'dot'     => 'bg-emerald-600',
                'badge'   => 'text-emerald-700 bg-emerald-100/60'
            ];
        case 'rejected':
            return [
                'label'   => 'Laporan Ditolak',
                'class'   => 'bg-rose-50 text-rose-800 border-rose-200',
                'dot'     => 'bg-rose-600',
                'badge'   => 'text-rose-700 bg-rose-100/60'
            ];
        default:
            return [
                'label'   => 'Tidak Diketahui',
                'class'   => 'bg-slate-100 text-slate-700 border-slate-200',
                'dot'     => 'bg-slate-400',
                'badge'   => 'text-slate-700 bg-slate-100'
            ];
    }
}

/**
 * Pembuat Nomor Tiket Resmi
 */
function generateTicketNumber(): string {
    return 'LP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}
