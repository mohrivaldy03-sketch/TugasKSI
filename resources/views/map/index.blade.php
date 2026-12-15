@extends('layouts.app')

@section('title', 'Peta Sebaran Titik Pengaduan')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- Top Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
                <a href="{{ route('home') }}" class="hover:text-primary-600">Beranda</a>
                <span>/</span>
                <span class="text-navy-900 font-bold">Pemetaan Digital</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">Peta Sebaran Titik Pengaduan</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Visualisasi spasial titik permasalahan lingkungan hidup yang dilaporkan oleh masyarakat.
            </p>
        </div>

        <!-- Filter Map Form -->
        <form method="GET" action="{{ route('map.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="kategori" onchange="this.form.submit()" class="px-3.5 py-2 text-xs border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->slug }}" {{ request('kategori') === $cat->slug ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>

            <select name="status" onchange="this.form.submit()" class="px-3.5 py-2 text-xs border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                <option value="">Semua Status</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>Sedang Ditindaklanjuti</option>
                <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Selesai Ditangani</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
            </select>

            @if(request()->filled('kategori') || request()->filled('status'))
                <a href="{{ route('map.index') }}" class="px-3.5 py-2 text-xs text-slate-600 hover:text-navy-900 border border-slate-300 rounded-xl bg-white hover:bg-slate-50 font-semibold">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Peta Sebaran Utama -->
    <div class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
        
        <!-- Legenda Status Peta -->
        <div class="p-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between text-xs text-slate-600 gap-3">
            <div class="flex items-center space-x-4">
                <span class="font-bold text-navy-900 uppercase tracking-wider text-[11px]">Legenda Titik:</span>
                <span class="inline-flex items-center space-x-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                    <span>Menunggu Verifikasi</span>
                </span>
                <span class="inline-flex items-center space-x-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-primary-600"></span>
                    <span>Sedang Ditindaklanjuti</span>
                </span>
                <span class="inline-flex items-center space-x-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                    <span>Selesai Ditangani</span>
                </span>
            </div>
            <div>
                <span>Total <strong>{{ count($points) }}</strong> titik koordinat terpetakan</span>
            </div>
        </div>

        <div id="full-map" class="w-full h-[580px] bg-slate-100"></div>

    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const points = @json($points);
    
    const defaultLat = points.length > 0 ? points[0].lat : -6.2088;
    const defaultLng = points.length > 0 ? points[0].lng : 106.8456;

    const map = L.map('full-map').setView([defaultLat, defaultLng], 12);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap kontributor'
    }).addTo(map);

    const bounds = [];

    points.forEach(p => {
        let fillColor = '#f59e0b'; // amber
        if (p.status === 'resolved') fillColor = '#10b981'; // emerald
        if (p.status === 'in_progress') fillColor = '#2563eb'; // royal blue
        if (p.status === 'rejected') fillColor = '#f43f5e'; // rose

        const marker = L.circleMarker([p.lat, p.lng], {
            radius: 9,
            fillColor: fillColor,
            color: '#ffffff',
            weight: 2,
            opacity: 1,
            fillOpacity: 0.95
        }).addTo(map);

        const popupContent = `
            <div style="font-size: 12px; font-family: inherit; min-width: 220px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
                    <span style="font-family: monospace; font-size: 11px; background: #eff6ff; padding: 2px 4px; border-radius: 4px; font-weight: bold; color: #1d4ed8;">#${p.ticket}</span>
                    <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: ${fillColor};">${p.status_label}</span>
                </div>
                <div style="font-size: 10px; font-weight: 700; color: #2563eb; text-transform: uppercase; margin-bottom: 2px;">${p.category}</div>
                <h4 style="font-weight: 700; font-size: 13px; margin: 0 0 6px 0; color: #0f172a; line-height: 1.4;">${p.title}</h4>
                <p style="color: #64748b; font-size: 11px; margin: 0 0 4px 0;">Lokasi: ${p.address}</p>
                <div style="font-size: 10px; color: #94a3b8; margin-bottom: 8px;">Diajukan: ${p.created_at}</div>
                <a href="${p.url}" style="display: inline-block; background: #2563eb; color: #ffffff; padding: 5px 12px; border-radius: 6px; text-decoration: none; font-size: 11px; font-weight: 700;">Lihat Detail & Progres &rarr;</a>
            </div>
        `;

        marker.bindPopup(popupContent);
        bounds.push([p.lat, p.lng]);
    });

    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [40, 40] });
    }
});
</script>
@endpush
