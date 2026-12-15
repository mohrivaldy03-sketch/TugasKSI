<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/helper.php';
$currentUser = getCurrentUser();
$flash = getFlash();
$pageTitle = $pageTitle ?? 'Sistem Pengaduan Lingkungan Terpadu';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Portal Lapor Lingkungan</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb', // Royal Blue
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                            950: '#172554',
                        },
                        navy: {
                            800: '#1e293b',
                            900: '#0f172a',
                            950: '#020617',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <!-- Custom Modern Blue Stylesheet -->
    <link rel="stylesheet" href="<?= baseUrl('assets/css/style.css') ?>">
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col antialiased selection:bg-primary-600 selection:text-white">

    <!-- Top Gov Bar Modern Blue -->
    <div class="bg-navy-950 text-slate-300 text-xs border-b border-navy-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex items-center justify-between">
            <div class="flex items-center space-x-2.5">
                <span class="inline-block w-2 h-2 rounded-full bg-primary-400 animate-pulse"></span>
                <span class="tracking-wide uppercase font-semibold text-[11px] text-slate-200">Portal Pengawasan & Penanganan Masalah Lingkungan</span>
            </div>
            <div class="hidden sm:flex items-center space-x-4 text-[11px] text-slate-400">
                <span>Pelayanan Publik Terintegrasi</span>
                <span class="text-slate-700">•</span>
                <span>Standar Keterbukaan Informasi Publik</span>
            </div>
        </div>
    </div>

    <!-- Main Navigation Header -->
    <header class="bg-white/95 backdrop-blur-md border-b border-slate-200 sticky top-0 z-40 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                
                <!-- Logo & Brand Title -->
                <div class="flex items-center space-x-3">
                    <a href="<?= baseUrl('index.php') ?>" class="flex items-center space-x-3 group">
                        <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-primary-700 to-primary-500 text-white flex items-center justify-center shadow-md shadow-primary-500/20 group-hover:from-primary-800 group-hover:to-primary-600 transition-all">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-.778.099-1.533.284-2.253" />
                            </svg>
                        </div>
                        <div>
                            <span class="block text-base font-extrabold text-navy-900 tracking-tight leading-tight group-hover:text-primary-700 transition-colors">
                                LAPOR LINGKUNGAN
                            </span>
                            <span class="block text-[11px] text-primary-600 font-semibold tracking-wide uppercase">
                                Sistem Respons Terpadu
                            </span>
                        </div>
                    </a>
                </div>

                <!-- Nav Menu Links Berdasarkan Role -->
                <nav class="hidden md:flex items-center space-x-1">
                    <a href="<?= baseUrl('index.php') ?>" class="px-3.5 py-2 text-sm font-medium text-slate-700 hover:text-primary-600 hover:bg-primary-50/50 rounded-lg transition-colors">
                        Beranda
                    </a>
                    <a href="<?= baseUrl('map.php') ?>" class="px-3.5 py-2 text-sm font-medium text-slate-700 hover:text-primary-600 hover:bg-primary-50/50 rounded-lg transition-colors">
                        Peta Sebaran
                    </a>

                    <?php if ($currentUser): ?>
                        <!-- Menu Khusus Role 1: Warga -->
                        <?php if ($currentUser['role'] === 'citizen'): ?>
                            <a href="<?= baseUrl('my_reports.php') ?>" class="px-3.5 py-2 text-sm font-medium text-slate-700 hover:text-primary-600 hover:bg-primary-50/50 rounded-lg transition-colors">
                                Laporan Saya
                            </a>
                        <?php endif; ?>

                        <!-- Menu Khusus Role 2: Petugas Lapangan -->
                        <?php if (in_array($currentUser['role'], ['officer', 'admin'], true)): ?>
                            <a href="<?= baseUrl('officer.php') ?>" class="px-3.5 py-2 text-sm font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg transition-colors inline-flex items-center space-x-1.5">
                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-7.5-6H19.5A2.25 2.25 0 0121.75 6v12a2.25 2.25 0 01-2.25 2.25H4.5A2.25 2.25 0 012.25 18V6A2.25 2.25 0 014.5 3.75z" />
                                </svg>
                                <span>Ruang Eksekusi Petugas</span>
                            </a>
                        <?php endif; ?>

                        <!-- Menu Khusus Role 3: Administrator -->
                        <?php if ($currentUser['role'] === 'admin'): ?>
                            <a href="<?= baseUrl('admin.php') ?>" class="px-3.5 py-2 text-sm font-semibold text-white bg-navy-900 hover:bg-navy-950 rounded-lg shadow-xs transition-colors inline-flex items-center space-x-1.5">
                                <svg class="w-4 h-4 text-slate-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                                </svg>
                                <span>Panel Manajemen Admin</span>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </nav>

                <!-- Action & User Auth Buttons -->
                <div class="flex items-center space-x-3">
                    <?php if ($currentUser): ?>
                        <div class="hidden sm:flex flex-col text-right">
                            <span class="text-xs font-bold text-slate-900"><?= e($currentUser['name']) ?></span>
                            <span class="text-[10px] uppercase tracking-wider font-semibold <?= $currentUser['role'] === 'admin' ? 'text-indigo-600' : ($currentUser['role'] === 'officer' ? 'text-blue-600' : 'text-slate-500') ?>">
                                <?= $currentUser['role'] === 'admin' ? 'Administrator Sistem' : ($currentUser['role'] === 'officer' ? 'Petugas Eksekusi' : 'Warga Pelapor') ?>
                            </span>
                        </div>

                        <?php if ($currentUser['role'] === 'citizen'): ?>
                            <a href="<?= baseUrl('create_report.php') ?>" class="inline-flex items-center space-x-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm shadow-primary-500/20 transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span>Buat Laporan</span>
                            </a>
                        <?php endif; ?>

                        <a href="<?= baseUrl('logout.php') ?>" title="Keluar Akun" class="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                            </svg>
                        </a>
                    <?php else: ?>
                        <a href="<?= baseUrl('login.php') ?>" class="text-sm font-semibold text-slate-700 hover:text-primary-600 px-3.5 py-2 rounded-lg hover:bg-slate-100 transition-colors">
                            Masuk Akun
                        </a>
                        <a href="<?= baseUrl('create_report.php') ?>" class="inline-flex items-center space-x-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm shadow-primary-500/20 transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>Ajukan Laporan</span>
                        </a>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </header>

    <!-- Flash Message Notification -->
    <?php if ($flash): ?>
        <?php
            $bgColors = [
                'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                'error'   => 'bg-rose-50 border-rose-200 text-rose-900',
                'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
                'info'    => 'bg-blue-50 border-blue-200 text-blue-900',
            ];
            $boxClass = $bgColors[$flash['type']] ?? $bgColors['info'];
        ?>
        <div class="border-b <?= $boxClass ?> py-3 px-4 shadow-2xs">
            <div class="max-w-7xl mx-auto flex items-center justify-between text-sm">
                <div class="flex items-center space-x-2.5">
                    <?php if ($flash['type'] === 'success'): ?>
                        <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    <?php elseif ($flash['type'] === 'warning' || $flash['type'] === 'error'): ?>
                        <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                    <?php else: ?>
                        <svg class="w-5 h-5 text-primary-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                        </svg>
                    <?php endif; ?>
                    <span class="font-medium"><?= e($flash['message']) ?></span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Content Area -->
    <main class="flex-grow">
