@extends('layouts.app')

@section('title', 'Riwayat Laporan Saya')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-10">
    
    <!-- Header Dashboard Warga -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
            <div class="flex items-center space-x-2 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
                <a href="{{ route('home') }}" class="hover:text-primary-600">Beranda</a>
                <span>/</span>
                <span class="text-navy-900 font-bold">Panel Warga</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">Riwayat Pengaduan Saya</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Pantau perkembangan penanganan seluruh berkas pengaduan yang telah Anda daftarkan ke sistem.
            </p>
        </div>
        <div>
            <a href="{{ route('reports.create') }}" class="inline-flex items-center space-x-2 bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-md shadow-primary-500/20 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Ajukan Pengaduan Baru</span>
            </a>
        </div>
    </div>

    <!-- Ringkasan Statistik Personal -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        <div class="p-5 bg-white border border-slate-200/90 rounded-2xl shadow-xs">
            <span class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Total Laporan Saya</span>
            <span class="mt-1 block text-2xl font-extrabold text-navy-900">{{ $stats['total'] }}</span>
        </div>
        <div class="p-5 bg-white border border-slate-200/90 rounded-2xl shadow-xs">
            <span class="block text-xs font-bold text-amber-600 uppercase tracking-wider">Menunggu Verifikasi</span>
            <span class="mt-1 block text-2xl font-extrabold text-amber-700">{{ $stats['pending'] }}</span>
        </div>
        <div class="p-5 bg-white border border-slate-200/90 rounded-2xl shadow-xs">
            <span class="block text-xs font-bold text-primary-600 uppercase tracking-wider">Sedang Ditindaklanjuti</span>
            <span class="mt-1 block text-2xl font-extrabold text-primary-700">{{ $stats['in_progress'] }}</span>
        </div>
        <div class="p-5 bg-white border border-slate-200/90 rounded-2xl shadow-xs">
            <span class="block text-xs font-bold text-emerald-600 uppercase tracking-wider">Telah Selesai</span>
            <span class="mt-1 block text-2xl font-extrabold text-emerald-700">{{ $stats['resolved'] }}</span>
        </div>
    </div>

    <!-- Tabel / Daftar Laporan -->
    <div class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h3 class="text-xs font-bold text-navy-900 uppercase tracking-wider">Daftar Tiket Pengaduan Terdaftar</h3>
            <span class="text-xs text-slate-500 font-medium">Total {{ $myReports->count() }} berkas</span>
        </div>

        @if($myReports->isEmpty())
            <div class="p-12 text-center max-w-sm mx-auto">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-primary-600 mx-auto flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m5.231 13.481L15 17.25m-4.5-15H5.625c-.621 0-1.125.504-1.125 1.125v16.5c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                </div>
                <h4 class="text-sm font-bold text-navy-900">Belum Ada Pengaduan</h4>
                <p class="text-xs text-slate-500 mt-1">Anda belum pernah mengajukan pengaduan lingkungan ke sistem ini.</p>
                <div class="mt-4">
                    <a href="{{ route('reports.create') }}" class="inline-block px-4 py-2 text-xs font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-xl shadow-xs transition-colors">
                        Mulai Pengaduan Pertama
                    </a>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase tracking-wider font-semibold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Nomor Tiket</th>
                            <th class="py-3 px-4">Klasifikasi</th>
                            <th class="py-3 px-4">Judul Permasalahan</th>
                            <th class="py-3 px-4">Tanggal Diajukan</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-slate-700">
                        @foreach($myReports as $rep)
                            @php $meta = $rep->getStatusMeta(); @endphp
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-3.5 px-4 font-mono font-bold text-navy-900">
                                    #{{ $rep->ticket_number }}
                                    @if($rep->is_anonymous)
                                        <span class="block text-[10px] font-sans font-semibold text-emerald-600">🛡️ Anonim Terproteksi</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 font-medium">
                                    <span class="inline-flex items-center text-[10px] font-bold px-2 py-0.5 rounded-md border uppercase tracking-wider {{ $rep->category ? $rep->category->getBadgeClass() : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                        {{ $rep->category->name ?? 'Umum' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 font-bold text-navy-900 max-w-xs truncate">
                                    <a href="{{ route('reports.show', $rep->ticket_number) }}" class="hover:text-primary-600 transition-colors">
                                        {{ $rep->title }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500 whitespace-nowrap">
                                    {{ $rep->created_at->translatedFormat('d F Y, H:i') }} WIB
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-semibold {{ $meta['class'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $meta['dot'] }}"></span>
                                        <span>{{ $meta['label'] }}</span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <a href="{{ route('reports.show', $rep->ticket_number) }}" class="font-bold text-primary-600 hover:text-primary-800 inline-flex items-center space-x-1">
                                        <span>Lihat Progres</span>
                                        <span>→</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

    </div>

</div>
@endsection
