@extends('layouts.app')

@section('title', 'Kebijakan Privasi & Keamanan Data')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-10 shadow-xs space-y-6">
        <div class="border-b border-slate-200 pb-5">
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold mb-3">
                <span>Perlindungan Data Pribadi</span>
                <span>•</span>
                <span>Versi {{ $termsConfig['current_version'] }}</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">
                Kebijakan Privasi Portal Lapor Lingkungan
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-2">
                Pembaruan terakhir: {{ $termsConfig['effective_date'] }}. Kami berkomitmen melindungi kerahasiaan identitas warga pelapor dan integritas data operasional.
            </p>
        </div>

        <div class="space-y-4 text-xs sm:text-sm text-slate-700 leading-relaxed">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <h2 class="font-bold text-navy-900 mb-1">1. Data yang Dikumpulkan</h2>
                <p class="text-xs text-slate-600">
                    Sistem mengumpulkan nama lengkap, alamat email, nomor telepon/WhatsApp, serta data teknis pengaduan (lokasi alamat, koordinat GPS, foto bukti, dan catatan klarifikasi) untuk keperluan verifikasi dan penanganan laporan lingkungan.
                </p>
            </div>

            <div class="p-4 rounded-xl bg-blue-50/60 border border-blue-200">
                <h2 class="font-bold text-navy-900 mb-1">2. Mode Anonim</h2>
                <p class="text-xs text-slate-600">
                    Apabila pelapor mengaktifkan Mode Anonim saat mengirim pengaduan, identitas asli pelapor (nama, email, dan nomor telepon) disamarkan sepenuhnya dari tampilan publik maupun ruang kerja Petugas Lapangan.
                </p>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <h2 class="font-bold text-navy-900 mb-1">3. Audit Pembukaan Identitas</h2>
                <p class="text-xs text-slate-600">
                    Pembukaan identitas pelapor anonim hanya dapat dilakukan oleh Administrator Sistem yang terotentikasi (termasuk Two-Factor Authentication) dengan menyertakan alasan hukum yang sah. Setiap pembukaan identitas dicatat permanen beserta waktu dan alamat IP.
                </p>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <h2 class="font-bold text-navy-900 mb-1">4. Pencatatan Persetujuan</h2>
                <p class="text-xs text-slate-600">
                    Untuk menjamin kepatuhan keamanan informasi di seluruh peran (Warga, Petugas, dan Administrator), setiap persetujuan Syarat & Ketentuan dicatat dengan versi dokumen, stempel waktu, alamat IP, dan informasi peramban.
                </p>
            </div>
        </div>

        <div class="pt-5 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
            <div>
                Lihat <a href="{{ route('terms.show') }}" class="font-bold text-primary-600 hover:underline">Syarat & Ketentuan Penggunaan</a>.
            </div>
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" class="inline-flex items-center justify-center px-4 py-2 bg-navy-900 hover:bg-navy-950 text-white font-bold rounded-xl transition-colors">
                ← Kembali
            </a>
        </div>
    </div>
</div>
@endsection
