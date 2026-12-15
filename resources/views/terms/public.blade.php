@extends('layouts.app')

@section('title', 'Syarat & Ketentuan Penggunaan Sistem')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-10 shadow-xs space-y-8">
        <!-- Header -->
        <div class="border-b border-slate-200 pb-6">
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-primary-700 text-xs font-bold mb-3">
                <span>Dokumen Kepatuhan & Tata Kelola Sistem</span>
                <span>•</span>
                <span>Versi {{ $termsConfig['current_version'] }}</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">
                Syarat &amp; Ketentuan Portal Lapor Lingkungan
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
                Berlaku efektif mulai <strong>{{ $termsConfig['effective_date'] }}</strong>. Ketentuan ini mengikat seluruh tingkatan pengguna sistem (Warga Pelapor, Petugas Lapangan Operasional, dan Administrator Sistem) berdasarkan UU RI No. 32 Tahun 2009 serta UU RI No. 25 Tahun 2009 tentang Pelayanan Publik.
            </p>
        </div>

        <!-- Klausul Per Role -->
        <div class="space-y-8">
            @foreach($termsConfig['roles'] as $roleKey => $section)
                <section class="rounded-2xl border {{ $roleKey === 'admin' ? 'border-slate-800 bg-slate-900 text-slate-100' : ($roleKey === 'officer' ? 'border-blue-200 bg-blue-50/40' : 'border-slate-200 bg-slate-50/70') }} p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $roleKey === 'admin' ? 'bg-indigo-950 text-indigo-300 border border-indigo-700' : ($roleKey === 'officer' ? 'bg-blue-100 text-blue-800 border border-blue-200' : 'bg-white text-primary-700 border border-slate-200') }}">
                            {{ $section['badge'] }}
                        </span>
                        <span class="text-[11px] font-mono {{ $roleKey === 'admin' ? 'text-slate-400' : 'text-slate-500' }}">
                            Cakupan Role: {{ strtoupper($roleKey) }}
                        </span>
                    </div>

                    <div>
                        <h2 class="text-lg font-bold {{ $roleKey === 'admin' ? 'text-white' : 'text-navy-900' }}">
                            {{ $section['title'] }}
                        </h2>
                        <p class="text-xs mt-1 {{ $roleKey === 'admin' ? 'text-slate-300' : 'text-slate-600' }}">
                            {{ $section['subtitle'] }}
                        </p>
                    </div>

                    <div class="space-y-3">
                        @foreach($section['clauses'] as $clause)
                            <div class="p-4 rounded-xl {{ $roleKey === 'admin' ? 'bg-slate-800/80 border border-slate-700' : 'bg-white border border-slate-200/80' }}">
                                <h3 class="text-xs font-bold {{ $roleKey === 'admin' ? 'text-indigo-300' : 'text-navy-900' }} mb-1">
                                    {{ $clause['title'] }}
                                </h3>
                                <p class="text-xs leading-relaxed {{ $roleKey === 'admin' ? 'text-slate-300' : 'text-slate-600' }}">
                                    {{ $clause['body'] }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <!-- Footer CTA -->
        <div class="pt-6 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
            <div class="text-slate-500">
                Lihat juga <a href="{{ route('privacy.show') }}" class="font-bold text-primary-600 hover:underline">Kebijakan Privasi & Perlindungan Data</a>.
            </div>
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" class="inline-flex items-center justify-center px-4 py-2 bg-navy-900 hover:bg-navy-950 text-white font-bold rounded-xl transition-colors">
                ← Kembali
            </a>
        </div>
    </div>
</div>
@endsection
