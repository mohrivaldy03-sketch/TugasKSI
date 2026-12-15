@extends('layouts.app')

@section('title', 'Beranda - Pengawasan Lingkungan Terpadu')

@section('content')
<!-- Hero Section Bulletproof High-Contrast Gradient -->
<section class="hero-banner-section relative overflow-hidden bg-grid-pattern text-white py-16 md:py-20" style="background-color: #07101e !important; background-image: radial-gradient(circle at 85% 15%, rgba(37, 99, 235, 0.45) 0%, transparent 45%), radial-gradient(circle at 10% 85%, rgba(5, 150, 105, 0.35) 0%, transparent 45%), linear-gradient(135deg, #050d18 0%, #0c1f38 35%, #1e3a8a 75%, #047857 100%) !important; color: #ffffff !important;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="max-w-3xl">
            <div class="inline-flex items-center space-x-2 px-3.5 py-1.5 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-semibold tracking-wide uppercase mb-6 border border-emerald-400/40 backdrop-blur-md">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Partisipasi Warga Berbasis Bukti Faktual</span>
            </div>
            
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight leading-tight" style="color: #ffffff !important;">
                Layanan Pengawasan & Penanganan Masalah Lingkungan
            </h1>
            
            <p class="mt-5 text-base sm:text-lg leading-relaxed max-w-2xl" style="color: #e2e8f0 !important;">
                Salurkan laporan kerusakan fasilitas jalan, timbunan sampah liar, saluran drainase mampet, dan pencemaran secara transparan dengan koordinat presisi.
            </p>
            
            <div class="mt-8 flex flex-wrap items-center gap-3.5">
                @auth
                    @if(Auth::user()->isOfficer() || Auth::user()->isAdmin())
                        <a href="{{ route('officer.index') }}" class="inline-flex items-center space-x-2 bg-white text-primary-700 hover:bg-blue-50 font-bold px-6 py-3.5 rounded-xl shadow-lg shadow-black/20 transition-all text-sm">
                            <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-7.5-6H19.5A2.25 2.25 0 0121.75 6v12a2.25 2.25 0 01-2.25 2.25H4.5A2.25 2.25 0 012.25 18V6A2.25 2.25 0 014.5 3.75z" />
                            </svg>
                            <span>Buka Ruang Kerja Petugas</span>
                        </a>
                    @else
                        <a href="{{ route('reports.create') }}" class="inline-flex items-center space-x-2 bg-gradient-to-r from-emerald-500 to-primary-600 hover:from-emerald-600 hover:to-primary-700 text-white font-bold px-6 py-3.5 rounded-xl shadow-lg shadow-emerald-500/25 transition-all text-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>Ajukan Pengaduan Sekarang</span>
                        </a>
                    @endif
                @else
                    <a href="{{ route('reports.create') }}" class="inline-flex items-center space-x-2 bg-gradient-to-r from-emerald-500 to-primary-600 hover:from-emerald-600 hover:to-primary-700 text-white font-bold px-6 py-3.5 rounded-xl shadow-lg shadow-emerald-500/25 transition-all text-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Ajukan Pengaduan Sekarang</span>
                    </a>
                @endauth

                <a href="#daftar-laporan" class="inline-flex items-center space-x-2 bg-white/10 hover:bg-white/20 text-white font-semibold px-5 py-3.5 rounded-xl border border-white/20 transition-all text-sm backdrop-blur-md">
                    <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <span>Daftar Pengaduan Terbuka</span>
                </a>

                <a href="{{ route('map.index') }}" class="inline-flex items-center space-x-1.5 text-blue-200 hover:text-white font-semibold px-3 py-3 text-sm transition-colors">
                    <span>Lihat Peta Spasial</span>
                    <span>→</span>
                </a>
            </div>
        </div>

        <!-- Kartu Ringkasan Kinerja (Guaranteed Dark Glass Cards) -->
        <div class="mt-14 grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="hero-stat-card p-5 hover:border-white/40 transition-all shadow-md" style="background-color: rgba(11, 20, 36, 0.78) !important; border: 1px solid rgba(255, 255, 255, 0.18) !important;">
                <span class="block text-xs font-bold text-slate-300 uppercase tracking-wider">Total Laporan</span>
                <span class="mt-2 block text-3xl font-black tracking-tight" style="color: #ffffff !important;">{{ number_format($stats['total']) }}</span>
                <span class="mt-1 block text-xs text-slate-400">Tercatat dalam basis data</span>
            </div>

            <div class="hero-stat-card p-5 hover:border-amber-400/50 transition-all shadow-md" style="background-color: rgba(11, 20, 36, 0.78) !important; border: 1px solid rgba(251, 191, 36, 0.35) !important;">
                <span class="block text-xs font-bold uppercase tracking-wider" style="color: #fcd34d !important;">Menunggu Verifikasi</span>
                <span class="mt-2 block text-3xl font-black tracking-tight" style="color: #fde047 !important;">{{ number_format($stats['pending']) }}</span>
                <span class="mt-1 block text-xs text-slate-400">Antrean validasi awal</span>
            </div>

            <div class="hero-stat-card p-5 hover:border-blue-400/50 transition-all shadow-md" style="background-color: rgba(11, 20, 36, 0.78) !important; border: 1px solid rgba(96, 165, 250, 0.35) !important;">
                <span class="block text-xs font-bold uppercase tracking-wider" style="color: #93c5fd !important;">Dalam Penanganan</span>
                <span class="mt-2 block text-3xl font-black tracking-tight" style="color: #60a5fa !important;">{{ number_format($stats['in_progress']) }}</span>
                <span class="mt-1 block text-xs text-slate-400">Tim lapangan diterjunkan</span>
            </div>

            <div class="hero-stat-card p-5 hover:border-emerald-400/55 transition-all shadow-md" style="background-color: rgba(11, 20, 36, 0.78) !important; border: 1px solid rgba(52, 211, 153, 0.40) !important;">
                <span class="block text-xs font-bold uppercase tracking-wider" style="color: #6ee7b7 !important;">Tuntas Diselesaikan</span>
                <span class="mt-2 block text-3xl font-black tracking-tight" style="color: #34d399 !important;">{{ number_format($stats['resolved']) }}</span>
                <span class="mt-1 block text-xs font-semibold" style="color: #6ee7b7 !important;">{{ $resolvedPercent }}% Tingkat Penanganan</span>
            </div>
        </div>
    </div>
</section>

<!-- Peta Mini Ringkasan Sebaran -->
@if(!empty($mapPoints))
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-10">
    <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-navy-900 uppercase tracking-wider">Pemetaan Titik Pengaduan Warga</h3>
                <p class="text-xs text-slate-500">Klik penanda koordinat pada peta untuk melihat nomor tiket dan ringkasan masalah</p>
            </div>
            <a href="{{ route('map.index') }}" class="text-xs font-bold text-primary-600 hover:text-primary-800 inline-flex items-center space-x-1">
                <span>Buka Tampilan Peta Penuh</span>
                <span>→</span>
            </a>
        </div>
        <div id="mini-map" class="w-full h-72 z-10 bg-slate-100"></div>
    </div>
</section>
@endif

<!-- Daftar Laporan & Filter Section -->
<section id="daftar-laporan" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    
    <!-- Filter Toolbar Modern -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-5 mb-8 shadow-xs">
        <form method="GET" action="{{ route('home') }}#daftar-laporan" class="space-y-4">
            
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5">
                <!-- Search Input -->
                <div class="md:col-span-5">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pencarian Laporan</label>
                    <div class="relative">
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nomor tiket atau judul masalah..." 
                               class="w-full pl-9 pr-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 placeholder-slate-400 transition-all">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </div>
                </div>

                <!-- Category Filter -->
                <div class="md:col-span-4">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Klasifikasi Masalah</label>
                    <select name="kategori" class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->slug }}" {{ request('kategori') === $cat->slug ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Filter -->
                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Status Penanganan</label>
                    <select name="status" class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                        <option value="">Semua Status</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>Sedang Ditindaklanjuti</option>
                        <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Selesai Ditangani</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Laporan Ditolak</option>
                    </select>
                </div>
            </div>

            <!-- Action Filter Buttons -->
            <div class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs">
                <span class="text-slate-500 font-medium">
                    Menampilkan <strong class="text-navy-900 font-bold">{{ $reports->count() }}</strong> berkas pengaduan publik
                </span>
                <div class="flex items-center space-x-2">
                    @if(request()->filled('q') || request()->filled('kategori') || request()->filled('status'))
                        <a href="{{ route('home') }}#daftar-laporan" class="px-3.5 py-2 text-slate-600 hover:text-navy-900 border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors font-medium">
                            Atur Ulang Filter
                        </a>
                    @endif
                    <button type="submit" class="px-5 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg font-bold shadow-xs transition-colors">
                        Terapkan Filter
                    </button>
                </div>
            </div>

        </form>
    </div>

    <!-- Grid Kartu Laporan Modern Blue -->
    @if($reports->isEmpty())
        <div class="bg-white border border-slate-200 rounded-2xl p-12 text-center max-w-xl mx-auto shadow-xs">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-primary-600 mx-auto flex items-center justify-center mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m5.231 13.481L15 17.25m-4.5-15H5.625c-.621 0-1.125.504-1.125 1.125v16.5c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-navy-900">Tidak Ada Laporan yang Cocok</h3>
            <p class="text-xs text-slate-500 mt-1">Silakan sesuaikan kata kunci pencarian atau bersihkan parameter filter Anda.</p>
            <div class="mt-4">
                <a href="{{ route('home') }}" class="inline-block px-4 py-2 text-xs font-bold text-primary-700 bg-primary-50 hover:bg-primary-100 rounded-lg border border-primary-100 transition-colors">
                    Lihat Seluruh Laporan
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($reports as $item)
                @php
                    $meta = $item->getStatusMeta();
                    $reporterDisplay = $item->is_anonymous ? 'Warga Terverifikasi (Anonim)' : $item->user->name;
                @endphp
                <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden hover:border-primary-400 hover:shadow-lg hover:shadow-primary-500/5 transition-all duration-200 flex flex-col justify-between group">
                    
                    <!-- Card Body -->
                    <div class="p-5">
                        
                        <!-- Header Bar: Ticket + Status Badge -->
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="inline-flex items-center text-[11px] font-mono font-bold text-slate-600 bg-slate-100 px-2.5 py-0.5 rounded-md">
                                #{{ $item->ticket_number }}
                            </span>
                            <span class="inline-flex items-center space-x-1.5 text-[11px] font-semibold px-2.5 py-0.5 rounded-full border {{ $meta['class'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $meta['dot'] }}"></span>
                                <span>{{ $meta['label'] }}</span>
                            </span>
                        </div>

                        <!-- Category Badge Pill -->
                        <div class="mb-2.5">
                            <span class="inline-flex items-center text-[10px] font-bold px-2.5 py-0.5 rounded-md border uppercase tracking-wider {{ $item->category ? $item->category->getBadgeClass() : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                {{ $item->category->name ?? 'Umum' }}
                            </span>
                        </div>

                        <!-- Title -->
                        <h3 class="text-base font-bold text-navy-900 leading-snug line-clamp-2 group-hover:text-primary-700 transition-colors">
                            <a href="{{ route('reports.show', $item->ticket_number) }}">
                                {{ $item->title }}
                            </a>
                        </h3>

                        <!-- Description Excerpt -->
                        <p class="mt-2 text-xs text-slate-600 line-clamp-3 leading-relaxed">
                            {{ $item->description }}
                        </p>

                        <!-- Attached Photo Thumbnail (if exists) -->
                        @if(!empty($item->image_url))
                            <div class="mt-3.5 rounded-xl overflow-hidden border border-slate-100 bg-slate-100 h-36">
                                <img src="{{ asset($item->image_url) }}" alt="Bukti Lapangan" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            </div>
                        @endif

                        <!-- Location & Date -->
                        <div class="mt-4 pt-3 border-t border-slate-100 space-y-1.5 text-xs text-slate-500">
                            <div class="flex items-start space-x-2">
                                <svg class="w-4 h-4 text-slate-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                </svg>
                                <span class="line-clamp-1">{{ $item->address }}</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>{{ $item->created_at->translatedFormat('d F Y, H:i') }} WIB</span>
                            </div>
                        </div>

                    </div>

                    <!-- Card Footer Modern -->
                    <div class="px-5 py-3.5 bg-slate-50/90 border-t border-slate-100 flex items-center justify-between text-xs">
                        <div class="flex items-center space-x-2.5 text-slate-500">
                            <span class="inline-flex items-center space-x-1 font-bold text-slate-700 bg-white border border-slate-200 px-2 py-0.5 rounded-md" title="Jumlah Dukungan Warga">
                                <svg class="w-3.5 h-3.5 text-primary-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M2 10.5a1.5 1.5 0 113 0v6a1.5 1.5 0 01-3 0v-6zM6 10.333v5.43a2 2 0 001.106 1.79l.05.025A4 4 0 008.943 18h5.416a2 2 0 001.962-1.608l1.2-6A2 2 0 0015.56 8H12V4a2 2 0 00-2-2 1 1 0 00-1 1v.667a4 4 0 01-.8 2.4L6.8 7.933a4 4 0 00-.8 2.4z" />
                                </svg>
                                <span>{{ $item->upvotes_count }}</span>
                            </span>
                            <span class="truncate max-w-[130px] text-slate-600">{{ $reporterDisplay }}</span>
                        </div>
                        <a href="{{ route('reports.show', $item->ticket_number) }}" class="font-bold text-primary-600 hover:text-primary-800 flex items-center space-x-1 group-hover:translate-x-0.5 transition-transform">
                            <span>Detail</span>
                            <span>→</span>
                        </a>
                    </div>

                </div>
            @endforeach
        </div>
    @endif

</section>
@endsection

@push('scripts')
@if(!empty($mapPoints))
<script>
document.addEventListener('DOMContentLoaded', function() {
    const mapElement = document.getElementById('mini-map');
    if (!mapElement) return;

    const points = @json($mapPoints);
    const defaultLat = points[0].lat;
    const defaultLng = points[0].lng;
    
    const map = L.map('mini-map', {
        scrollWheelZoom: false
    }).setView([defaultLat, defaultLng], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap kontributor'
    }).addTo(map);

    const bounds = [];

    points.forEach(p => {
        let fillColor = '#f59e0b'; // amber default pending
        if (p.status === 'resolved') fillColor = '#10b981'; // emerald
        if (p.status === 'in_progress') fillColor = '#2563eb'; // royal blue
        if (p.status === 'rejected') fillColor = '#f43f5e'; // rose

        const marker = L.circleMarker([p.lat, p.lng], {
            radius: 8,
            fillColor: fillColor,
            color: '#ffffff',
            weight: 2,
            opacity: 1,
            fillOpacity: 0.95
        }).addTo(map);

        const popupContent = `
            <div style="font-size: 12px; font-family: inherit;">
                <span style="font-family: monospace; font-size: 11px; background: #eff6ff; padding: 2px 4px; border-radius: 4px; font-weight: bold; color: #1d4ed8;">#${p.ticket}</span>
                <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; margin-left: 4px; color: ${fillColor};">[${p.status_label}]</span>
                <h4 style="font-weight: 700; margin-top: 6px; margin-bottom: 4px; font-size: 13px; color: #0f172a;">${p.title}</h4>
                <p style="color: #64748b; font-size: 11px; margin-bottom: 8px;">${p.address}</p>
                <a href="${p.url}" style="color: #2563eb; font-weight: 700; text-decoration: none; font-size: 11px;">Buka Berkas Laporan &rarr;</a>
            </div>
        `;

        marker.bindPopup(popupContent);
        bounds.push([p.lat, p.lng]);
    });

    if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [30, 30] });
    }
});
</script>
@endif
@endpush
