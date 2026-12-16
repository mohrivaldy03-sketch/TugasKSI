@extends('layouts.app')

@section('title', 'Pendaftaran Akun Warga')

@section('content')
@php
    $effectiveLockout = (int) ($lockoutSeconds ?? session('lockout_seconds') ?? 0);
@endphp
<div class="max-w-lg mx-auto px-4 py-12">
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-xs">

        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-primary-700 to-primary-500 text-white flex items-center justify-center mx-auto mb-3 shadow-md shadow-primary-500/20">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.375 12.375 0 014 19.235z" />
                </svg>
            </div>
            <h2 class="text-xl font-bold text-navy-900 tracking-tight">Pendaftaran Akun Pelapor Warga</h2>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                Registrasi diperlukan agar seluruh pengaduan yang diajukan memiliki penanggung jawab resmi guna menghindari laporan fiktif.
            </p>
        </div>

        @if($effectiveLockout > 0)
            <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900">
                <div class="font-bold mb-1">Batas Percobaan Pendaftaran Tercapai</div>
                <p class="text-[11px] text-rose-800">
                    Terlalu banyak permintaan pendaftaran dari perangkat ini. Silakan coba lagi dalam <strong class="font-mono">{{ $effectiveLockout }}</strong> detik.
                </p>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="redirect" value="{{ $redirect }}">

            <div>
                <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Lengkap (Sesuai Identitas)</label>
                <input type="text" id="name" name="name" required
                       value="{{ old('name') }}"
                       placeholder="Contoh: Ahmad Fauzi"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email Aktif</label>
                    <input type="email" id="email" name="email" required
                           value="{{ old('email') }}"
                           placeholder="nama@email.com"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nomor Telepon / WA</label>
                    <input type="text" id="phone" name="phone" required
                           value="{{ old('phone') }}"
                           placeholder="081234567890"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kata Sandi</label>
                    <input type="password" id="password" name="password" required minlength="6"
                           placeholder="Minimal 6 karakter"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Konfirmasi Sandi</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6"
                           placeholder="Ulangi kata sandi"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                </div>
            </div>

            <div class="p-3.5 bg-blue-50/70 border border-blue-200/80 rounded-xl space-y-2.5 text-[11px] text-slate-600 leading-relaxed">
                <div>
                    <span class="font-bold text-primary-800">Jaminan Keamanan & Verifikasi OTP Gmail:</span>
                    Informasi identitas Anda dienkripsi dan dilindungi. Setelah menekan tombol daftar, kode OTP 6 digit akan dikirim ke alamat email/Gmail Anda untuk memverifikasi akun sebelum diaktifkan.
                </div>

                <label for="terms" class="flex items-start space-x-2.5 pt-2.5 border-t border-blue-200/70 cursor-pointer">
                    <input type="checkbox" id="terms" name="terms" value="1" required {{ old('terms') ? 'checked' : '' }}
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <span class="text-slate-700">
                        Saya telah membaca dan menyetujui
                        <a href="{{ route('terms.show') }}" target="_blank" class="font-bold text-primary-700 hover:underline">Syarat & Ketentuan</a>
                        serta
                        <a href="{{ route('privacy.show') }}" target="_blank" class="font-bold text-primary-700 hover:underline">Kebijakan Privasi</a>
                        Portal Lapor Lingkungan. <span class="text-rose-600 font-bold">*</span>
                    </span>
                </label>

                @error('terms')
                    <p class="text-rose-600 font-semibold text-[11px]">{{ $message }}</p>
                @enderror
            </div>

            @include('partials.turnstile', ['action' => 'register', 'theme' => 'light'])

            <button type="submit" class="w-full py-3 px-4 bg-primary-600 hover:bg-primary-700 text-white font-bold text-sm rounded-xl shadow-md shadow-primary-500/20 transition-all mt-2">
                Daftar & Lanjutkan
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-600">
            Sudah memiliki akun terdaftar?
            <a href="{{ route('login', ['redirect' => $redirect]) }}" class="font-bold text-primary-600 hover:underline">
                Masuk di Sini
            </a>
        </div>

    </div>
</div>
@endsection
