<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Pengaduan Lingkungan Terpadu') | Portal Lapor Lingkungan</title>
    
    <!-- Google Fonts Preconnect & Load -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif'],
                    },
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
                            950: '#090d16',
                        },
                        eco: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                        }
                    },
                    boxShadow: {
                        '2xs': '0 1px 1px 0 rgba(0, 0, 0, 0.03)',
                        'xs': '0 1px 2px 0 rgba(0, 0, 0, 0.05)',
                        'soft': '0 4px 20px -2px rgba(15, 23, 42, 0.08)',
                    }
                }
            }
        }
    </script>

    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <!-- Custom Modern Blue Stylesheet & Inline Bulletproof Style -->
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --primary-light: #eff6ff;
            --navy: #0f172a;
            --surface: #f8fafc;
        }

        html {
            -webkit-text-size-adjust: 100%;
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
            color: #0f172a;
            background-color: #f8fafc;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        @supports (overflow-x: clip) {
            body {
                overflow-x: clip;
            }
        }

        img, video {
            max-width: 100%;
            height: auto;
        }

        /* Guaranteed Fallback Hero Section - NEVER BLANK WHITE */
        .hero-banner-section {
            background-color: #07101e !important;
            background-image: 
                radial-gradient(circle at 85% 15%, rgba(37, 99, 235, 0.35) 0%, transparent 45%),
                radial-gradient(circle at 10% 85%, rgba(5, 150, 105, 0.30) 0%, transparent 45%),
                linear-gradient(135deg, #060e1b 0%, #0c1f38 35%, #1e3a8a 75%, #047857 100%) !important;
            color: #ffffff !important;
        }

        .bg-grid-pattern {
            background-size: 32px 32px;
            background-image: 
                linear-gradient(to right, rgba(255, 255, 255, 0.06) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.06) 1px, transparent 1px);
        }

        /* Guaranteed Dark Contrast Cards */
        .hero-stat-card {
            background: rgba(11, 20, 36, 0.75) !important;
            backdrop-filter: blur(12px) !important;
            -webkit-backdrop-filter: blur(12px) !important;
            border: 1px solid rgba(255, 255, 255, 0.18) !important;
            border-radius: 1rem;
        }

        /* Leaflet Reset Protection against Tailwind preflight */
        .leaflet-pane img,
        .leaflet-tile,
        .leaflet-marker-icon,
        .leaflet-marker-shadow,
        .leaflet-tile-container img,
        .leaflet-zoom-animated img {
            max-width: none !important;
            max-height: none !important;
            width: auto;
            padding: 0 !important;
            margin: 0 !important;
        }
        .leaflet-container {
            z-index: 10 !important;
            font-family: inherit !important;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col antialiased selection:bg-primary-600 selection:text-white" data-authenticated="{{ auth()->check() ? '1' : '0' }}">

    <!-- Top Gov Bar Modern Blue -->
    <div class="bg-slate-900 text-slate-300 text-xs border-b border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex items-center justify-between">
            <div class="flex items-center space-x-2.5 min-w-0">
                <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
                <span class="sm:hidden truncate tracking-wide uppercase font-semibold text-[11px] text-slate-200">Portal Layanan Lingkungan Hidup</span>
                <span class="hidden sm:inline tracking-wide uppercase font-semibold text-[11px] text-slate-200">Portal Pengawasan &amp; Penanganan Masalah Lingkungan Hidup</span>
            </div>
            <div class="hidden sm:flex items-center space-x-4 text-[11px] text-slate-400">
                <span class="flex items-center space-x-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span><span>Pelayanan Aktif 24/7</span></span>
                <span class="text-slate-700">•</span>
                @guest
                    <a href="{{ route('login') }}" class="text-slate-300 hover:text-white transition-colors">Warga</a>
                    <span class="text-slate-700">|</span>
                    <a href="{{ route('officer.login') }}" class="text-blue-400 hover:text-blue-300 transition-colors">Petugas</a>
                    <span class="text-slate-700">|</span>
                    <a href="{{ route('admin.login') }}" class="text-indigo-400 hover:text-indigo-300 transition-colors">Admin</a>
                @else
                    <span>Keterbukaan Informasi Publik & Akuntabilitas</span>
                @endguest
            </div>
        </div>
    </div>

    <!-- Main Navigation Header (Higher Z-Index above Leaflet Controls) -->
    <header class="bg-white/95 backdrop-blur-md border-b border-slate-200 sticky top-0 z-[1050] shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 sm:h-20 gap-2">
                
                <!-- Logo & Brand Title -->
                <div class="flex items-center space-x-2 sm:space-x-3 min-w-0">
                    <a href="{{ route('home') }}" class="flex items-center space-x-2 sm:space-x-3 group min-w-0">
                        <div class="w-9 h-9 sm:w-11 sm:h-11 shrink-0 rounded-xl bg-gradient-to-tr from-primary-700 to-primary-500 text-white flex items-center justify-center shadow-md shadow-primary-500/20 group-hover:from-primary-800 group-hover:to-primary-600 transition-all">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-.778.099-1.533.284-2.253" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-sm sm:text-base font-extrabold text-navy-900 tracking-tight leading-tight group-hover:text-primary-700 transition-colors truncate">
                                LAPOR LINGKUNGAN
                            </span>
                            <span class="hidden sm:block text-[11px] text-primary-600 font-semibold tracking-wide uppercase">
                                Sistem Respons Terpadu
                            </span>
                        </div>
                    </a>
                </div>

                <!-- Nav Menu Links Berdasarkan Role -->
                <nav class="hidden lg:flex items-center space-x-1">
                    <a href="{{ route('home') }}" class="px-3.5 py-2 text-sm font-medium {{ request()->routeIs('home') ? 'text-primary-600 bg-primary-50/70' : 'text-slate-700 hover:text-primary-600 hover:bg-primary-50/50' }} rounded-lg transition-colors">
                        Beranda
                    </a>
                    <a href="{{ route('map.index') }}" class="px-3.5 py-2 text-sm font-medium {{ request()->routeIs('map.index') ? 'text-primary-600 bg-primary-50/70' : 'text-slate-700 hover:text-primary-600 hover:bg-primary-50/50' }} rounded-lg transition-colors">
                        Peta Sebaran
                    </a>

                    @auth
                        <!-- Menu Warga -->
                        @if(Auth::user()->isCitizen())
                            <a href="{{ route('reports.my') }}" class="px-3.5 py-2 text-sm font-medium {{ request()->routeIs('reports.my') ? 'text-primary-600 bg-primary-50/70' : 'text-slate-700 hover:text-primary-600 hover:bg-primary-50/50' }} rounded-lg transition-colors">
                                Laporan Saya
                            </a>
                        @endif

                        <!-- Menu Petugas Lapangan -->
                        @if(Auth::user()->isOfficer() || Auth::user()->isAdmin())
                            <a href="{{ route('officer.index') }}" class="px-3.5 py-2 text-sm font-semibold {{ request()->routeIs('officer.*') ? 'text-blue-800 bg-blue-100' : 'text-blue-700 bg-blue-50 hover:bg-blue-100' }} border border-blue-200 rounded-lg transition-colors inline-flex items-center space-x-1.5">
                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-7.5-6H19.5A2.25 2.25 0 0121.75 6v12a2.25 2.25 0 01-2.25 2.25H4.5A2.25 2.25 0 012.25 18V6A2.25 2.25 0 014.5 3.75z" />
                                </svg>
                                <span>Ruang Eksekusi Petugas</span>
                            </a>
                        @endif

                        <!-- Menu Administrator -->
                        @if(Auth::user()->isAdmin())
                            <a href="{{ route('admin.index') }}" class="px-3.5 py-2 text-sm font-semibold text-white {{ request()->routeIs('admin.*') ? 'bg-primary-700' : 'bg-navy-900 hover:bg-navy-950' }} rounded-lg shadow-xs transition-colors inline-flex items-center space-x-1.5">
                                <svg class="w-4 h-4 text-slate-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                                </svg>
                                <span>Panel Manajemen Admin</span>
                            </a>
                        @endif
                    @endauth
                </nav>

                <!-- Action & User Auth Buttons -->
                <div class="flex items-center space-x-1.5 sm:space-x-3">
                    @auth
                        <div class="hidden sm:flex flex-col text-right">
                            <span class="text-xs font-bold text-slate-900">{{ Auth::user()->name }}</span>
                            <span class="text-[10px] uppercase tracking-wider font-semibold {{ Auth::user()->role === 'admin' ? 'text-indigo-600' : (Auth::user()->role === 'officer' ? 'text-blue-600' : 'text-slate-500') }}">
                                {{ Auth::user()->role === 'admin' ? 'Administrator Sistem' : (Auth::user()->role === 'officer' ? 'Petugas Eksekusi' : 'Warga Pelapor') }}
                            </span>
                        </div>

                        @if(Auth::user()->isCitizen())
                            <a href="{{ route('reports.create') }}" title="Buat Laporan" aria-label="Buat Laporan" class="inline-flex items-center space-x-1.5 sm:space-x-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold px-3 py-2 sm:px-4 sm:py-2.5 rounded-lg shadow-sm shadow-primary-500/20 transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span class="hidden sm:inline">Buat Laporan</span>
                            </a>
                        @endif

                        <form method="POST" action="{{ route('logout') }}" class="inline-block">
                            @csrf
                            <button type="submit" title="Keluar Akun" class="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                                </svg>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center text-sm font-semibold text-slate-700 hover:text-primary-600 px-3.5 py-2 rounded-lg hover:bg-slate-100 transition-colors">
                            Masuk Akun
                        </a>
                        <a href="{{ route('reports.create') }}" title="Ajukan Laporan" aria-label="Ajukan Laporan" class="inline-flex items-center space-x-1.5 sm:space-x-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold px-3 py-2 sm:px-4 sm:py-2.5 rounded-lg shadow-sm shadow-primary-500/20 transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span class="hidden sm:inline">Ajukan Laporan</span>
                        </a>
                    @endauth

                    <!-- Tombol Menu Mobile -->
                    <button id="mobile-menu-button" type="button"
                            class="lg:hidden inline-flex items-center justify-center p-2 rounded-lg text-slate-600 hover:text-primary-600 hover:bg-slate-100 transition-colors"
                            aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobile-menu">
                        <svg data-menu-icon="open" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                        </svg>
                        <svg data-menu-icon="close" class="w-6 h-6 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

            </div>
        </div>

        <!-- Navigasi Mobile -->
        <div id="mobile-menu" class="lg:hidden hidden border-t border-slate-200 bg-white shadow-lg">
            <div class="px-4 sm:px-6 py-3 space-y-1 max-h-[calc(100vh-7rem)] overflow-y-auto">
                <a href="{{ route('home') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-semibold {{ request()->routeIs('home') ? 'bg-primary-50 text-primary-700' : 'text-slate-700 hover:bg-slate-50' }}">
                    Beranda
                </a>
                <a href="{{ route('map.index') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-semibold {{ request()->routeIs('map.index') ? 'bg-primary-50 text-primary-700' : 'text-slate-700 hover:bg-slate-50' }}">
                    Peta Sebaran
                </a>

                @auth
                    @if(Auth::user()->isCitizen())
                        <a href="{{ route('reports.my') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-semibold {{ request()->routeIs('reports.my') ? 'bg-primary-50 text-primary-700' : 'text-slate-700 hover:bg-slate-50' }}">
                            Laporan Saya
                        </a>
                        <a href="{{ route('reports.create') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-semibold {{ request()->routeIs('reports.create') ? 'bg-primary-50 text-primary-700' : 'text-slate-700 hover:bg-slate-50' }}">
                            Buat Laporan Baru
                        </a>
                    @endif

                    @if(Auth::user()->isOfficer() || Auth::user()->isAdmin())
                        <a href="{{ route('officer.index') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-semibold {{ request()->routeIs('officer.*') ? 'bg-blue-100 text-blue-800' : 'bg-blue-50 text-blue-700' }}">
                            Ruang Eksekusi Petugas
                        </a>
                    @endif

                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('admin.index') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-semibold text-white {{ request()->routeIs('admin.*') ? 'bg-primary-700' : 'bg-navy-900' }}">
                            Panel Manajemen Admin
                        </a>
                    @endif

                    <div class="pt-3 mt-2 border-t border-slate-200">
                        <div class="px-3 py-2">
                            <p class="text-sm font-bold text-navy-900 truncate">{{ Auth::user()->name }}</p>
                            <p class="text-[10px] uppercase tracking-wider font-semibold {{ Auth::user()->role === 'admin' ? 'text-indigo-600' : (Auth::user()->role === 'officer' ? 'text-blue-600' : 'text-slate-500') }}">
                                {{ Auth::user()->role === 'admin' ? 'Administrator Sistem' : (Auth::user()->role === 'officer' ? 'Petugas Eksekusi' : 'Warga Pelapor') }}
                            </p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center space-x-2 px-3 py-2.5 rounded-lg text-sm font-semibold text-rose-600 hover:bg-rose-50 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                                </svg>
                                <span>Keluar Akun</span>
                            </button>
                        </form>
                    </div>
                @else
                    <div class="pt-3 mt-2 border-t border-slate-200">
                        <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Masuk sebagai</p>
                        <a href="{{ route('login') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Portal Warga Pelapor
                        </a>
                        <a href="{{ route('officer.login') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-semibold text-blue-700 hover:bg-blue-50">
                            Portal Petugas Operasional
                        </a>
                        <a href="{{ route('admin.login') }}" class="flex items-center px-3 py-2.5 rounded-lg text-sm font-semibold text-indigo-700 hover:bg-indigo-50">
                            Portal Administrator
                        </a>
                    </div>
                @endauth
            </div>
        </div>
    </header>

    <!-- Flash Message Notification -->
    @if(session('success'))
        <div class="border-b bg-emerald-50 border-emerald-200 text-emerald-900 py-3 px-4 shadow-2xs">
            <div class="max-w-7xl mx-auto flex items-center justify-between text-sm">
                <div class="flex items-center space-x-2.5">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
            </div>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="border-b bg-rose-50 border-rose-200 text-rose-900 py-3 px-4 shadow-2xs">
            <div class="max-w-7xl mx-auto flex items-center justify-between text-sm">
                <div class="flex items-center space-x-2.5">
                    <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <span class="font-medium">
                        {{ session('error') ?? $errors->first() }}
                    </span>
                </div>
            </div>
        </div>
    @endif

    @if(session('warning'))
        <div class="border-b bg-amber-50 border-amber-200 text-amber-900 py-3 px-4 shadow-2xs">
            <div class="max-w-7xl mx-auto flex items-center justify-between text-sm">
                <div class="flex items-center space-x-2.5">
                    <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <span class="font-medium">{{ session('warning') }}</span>
                </div>
            </div>
        </div>
    @endif

    @if(session('info'))
        <div class="border-b bg-blue-50 border-blue-200 text-blue-900 py-3 px-4 shadow-2xs">
            <div class="max-w-7xl mx-auto flex items-center justify-between text-sm">
                <div class="flex items-center space-x-2.5">
                    <svg class="w-5 h-5 text-primary-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    </svg>
                    <span class="font-medium">{{ session('info') }}</span>
                </div>
            </div>
        </div>
    @endif

    @if(request()->query('session') === 'ended')
        @php
            $endedReason = request()->query('reason');
            $endedMessage = match ($endedReason) {
                'idle_timeout' => 'Sesi Anda berakhir otomatis karena tidak ada aktivitas.',
                'concurrent_login' => 'Sesi Anda berakhir karena akun ini baru saja login di browser atau perangkat lain.',
                default => 'Sesi di tab ini telah berakhir karena akun ini aktif di tab lain.',
            };
        @endphp
        <div class="border-b bg-rose-50 border-rose-200 text-rose-900 py-3 px-4 shadow-2xs">
            <div class="max-w-7xl mx-auto flex items-center space-x-2.5 text-sm">
                <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <span class="font-medium">{{ $endedMessage }} Silakan masuk kembali jika diperlukan.</span>
            </div>
        </div>
    @endif

    <!-- Main Content Area -->
    <main class="flex-grow">
        @yield('content')
    </main>

    <!-- Institutional Footer Modern Slate-Navy -->
    <footer class="bg-slate-900 text-slate-400 text-sm mt-20 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                
                <!-- Col 1: Instansi & Dasar Hukum -->
                <div class="md:col-span-2 space-y-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-primary-700 to-primary-500 text-white flex items-center justify-center shadow-md shadow-primary-500/20">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-.778.099-1.533.284-2.253" />
                            </svg>
                        </div>
                        <div>
                            <span class="block text-white font-extrabold text-base leading-tight">SISTEM PENGADUAN LINGKUNGAN</span>
                            <span class="block text-xs text-primary-400 font-semibold">Portal Pelayanan Publik & Tanggap Masalah Lingkungan</span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed max-w-md">
                        Platform digital pelayanan terpadu untuk memfasilitasi pelaporan kerusakan fasilitas umum, timbunan sampah, saluran air tersumbat, dan pencemaran lingkungan hidup demi lingkungan yang sehat dan tertata.
                    </p>
                    <div class="text-[11px] text-slate-400 border-l-2 border-primary-600 pl-3">
                        <span class="font-bold text-slate-300">Dasar Hukum:</span><br>
                        UU RI No. 32 Tahun 2009 tentang Perlindungan & Pengelolaan Lingkungan Hidup serta UU No. 25 Tahun 2009 tentang Pelayanan Publik.
                    </div>
                </div>

                <!-- Col 2: Tautan Layanan & Akses Sistem -->
                <div>
                    <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider mb-3">Layanan Pengaduan</h4>
                    <ul class="space-y-2 text-xs">
                        <li><a href="{{ route('home') }}" class="hover:text-primary-400 transition-colors">Semua Laporan Publik</a></li>
                        <li><a href="{{ route('reports.create') }}" class="hover:text-primary-400 transition-colors">Ajukan Pengaduan Baru</a></li>
                        <li><a href="{{ route('map.index') }}" class="hover:text-primary-400 transition-colors">Peta Sebaran Titik Masalah</a></li>
                    </ul>
                    <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider mt-4 mb-2">Akses Sistem</h4>
                    <ul class="space-y-1.5 text-xs">
                        <li><a href="{{ route('login') }}" class="text-slate-400 hover:text-white transition-colors">Portal Warga Pelapor</a></li>
                        <li><a href="{{ route('officer.login') }}" class="text-blue-400 hover:text-blue-300 transition-colors">Portal Petugas Operasional</a></li>
                        <li><a href="{{ route('admin.login') }}" class="text-indigo-400 hover:text-indigo-300 transition-colors">Portal Administrator</a></li>
                    </ul>
                </div>

                <!-- Col 3: Posko & Kontak Resmi -->
                <div>
                    <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider mb-3">Posko Respons Lapangan</h4>
                    <ul class="space-y-2 text-xs text-slate-400">
                        <li class="flex items-start space-x-2">
                            <span class="text-slate-300 font-medium">Jam Kerja:</span>
                            <span>Senin - Jumat (08.00 - 17.00 WIB)</span>
                        </li>
                        <li class="flex items-start space-x-2">
                            <span class="text-slate-300 font-medium">Layanan Tanggap:</span>
                            <span>Siaga Kebersihan & Fasilitas</span>
                        </li>
                        <li class="flex items-start space-x-2">
                            <span class="text-slate-300 font-medium">Email:</span>
                            <span class="text-primary-300 font-mono">pengaduan@lingkungan.go.id</span>
                        </li>
                        <li class="flex items-start space-x-2">
                            <span class="text-slate-300 font-medium">Privasi:</span>
                            <span>Kerahasiaan Identitas Pelapor Terlindungi</span>
                        </li>
                    </ul>
                </div>

            </div>

            <!-- Bottom Sub-Footer -->
            <div class="mt-10 pt-6 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-400">
                <p>© 2026 Sistem Pengaduan Lingkungan Terpadu. Seluruh hak cipta dilindungi undang-undang.</p>
                <div class="flex items-center space-x-4 mt-3 sm:mt-0 text-[11px]">
                    <a href="{{ route('terms.show') }}" class="hover:text-slate-200 transition-colors">Syarat & Ketentuan</a>
                    <span>•</span>
                    <a href="{{ route('privacy.show') }}" class="hover:text-slate-200 transition-colors">Kebijakan Privasi</a>
                    <span>•</span>
                    <a href="{{ route('terms.show') }}" class="hover:text-slate-200 transition-colors">Keamanan Sistem Informasi</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const pendingKey = 'ksi_pending_login';
            const kickedKey = 'ksi_kicked';
            const eventKey = 'ksi_auth_event';
            const channelName = 'ksi-auth';

            function getTabId() {
                try {
                    let id = sessionStorage.getItem('ksi_tab_id');
                    if (!id) {
                        id = 'tab-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2);
                        sessionStorage.setItem('ksi_tab_id', id);
                    }
                    return id;
                } catch (e) {
                    return 'tab-' + Date.now().toString(36);
                }
            }

            function broadcastLogout() {
                const envelope = {
                    type: 'logout',
                    tabId: getTabId(),
                    at: Date.now(),
                    nonce: Math.random().toString(36).slice(2)
                };

                try {
                    if ('BroadcastChannel' in window) {
                        const channel = new BroadcastChannel(channelName);
                        channel.postMessage(envelope);
                        channel.close();
                    }
                } catch (e) {}

                try {
                    localStorage.setItem(eventKey, JSON.stringify(envelope));
                } catch (e) {}
            }

            document.addEventListener('submit', function (event) {
                const form = event.target;
                if (!(form instanceof HTMLFormElement)) {
                    return;
                }

                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method !== 'POST') {
                    return;
                }

                let pathname = '';
                try {
                    pathname = new URL(form.action, window.location.origin).pathname;
                } catch (e) {
                    return;
                }

                if (/\/logout$/.test(pathname)) {
                    broadcastLogout();
                }

                if (/\/login$/.test(pathname) || /\/petugas\/login$/.test(pathname) || /\/admin-auth\/login$/.test(pathname) || /\/register$/.test(pathname)) {
                    try {
                        sessionStorage.setItem(pendingKey, '1');
                        sessionStorage.removeItem(kickedKey);
                    } catch (e) {}
                }
            }, true);

            @auth
            try {
                if (sessionStorage.getItem(kickedKey) === '1') {
                    const homeUrl = @json(route('home'));
                    const current = new URL(window.location.href);
                    const home = new URL(homeUrl, window.location.origin);
                    const alreadyOnEndedHome = current.pathname === home.pathname
                        && current.searchParams.get('session') === 'ended';

                    if (!alreadyOnEndedHome) {
                        window.location.replace(homeUrl + '?session=ended&reason=other_tab');
                    }
                }
            } catch (e) {}
            @endauth
        })();
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const menuButton = document.getElementById('mobile-menu-button');
            const mobileMenu = document.getElementById('mobile-menu');
            if (!menuButton || !mobileMenu) return;

            const iconOpen = menuButton.querySelector('[data-menu-icon="open"]');
            const iconClose = menuButton.querySelector('[data-menu-icon="close"]');

            function setMenu(open) {
                menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
                mobileMenu.classList.toggle('hidden', !open);
                if (iconOpen) iconOpen.classList.toggle('hidden', open);
                if (iconClose) iconClose.classList.toggle('hidden', !open);
            }

            menuButton.addEventListener('click', function () {
                setMenu(mobileMenu.classList.contains('hidden'));
            });

            mobileMenu.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    setMenu(false);
                });
            });

            document.addEventListener('click', function (event) {
                if (mobileMenu.classList.contains('hidden')) return;
                if (mobileMenu.contains(event.target) || menuButton.contains(event.target)) return;
                setMenu(false);
            });

            window.addEventListener('resize', function () {
                if (window.innerWidth >= 1024) setMenu(false);
            });
        });
    </script>

    @include('partials.session-monitor')
    @stack('scripts')
</body>
</html>
