@extends('layouts.app')

@section('title', 'Tantangan Two-Factor Authentication (2FA) - Administrator')

@section('content')
@php
    $effectiveLockout = (int) ($lockoutSeconds ?? session('lockout_seconds') ?? 0);
@endphp

<div class="max-w-md mx-auto px-4 py-12">
    <div class="bg-slate-900 border-2 border-slate-700/80 rounded-2xl p-6 sm:p-8 shadow-2xl relative overflow-hidden text-slate-100">
        
        <!-- Top Security Stripe Crimson Red / Indigo -->
        <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-indigo-500 via-rose-500 to-indigo-600"></div>

        <!-- Header -->
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-slate-800 border border-slate-700 text-indigo-400 flex items-center justify-center mx-auto mb-3 shadow-inner">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                </svg>
            </div>
            <div class="inline-flex items-center space-x-1.5 px-3 py-0.5 rounded-full bg-indigo-950 border border-indigo-700/60 text-indigo-300 text-[11px] font-bold mb-2">
                <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                <span>Verifikasi Dua Langkah</span>
            </div>
            <h2 class="text-xl font-extrabold text-white tracking-tight">Verifikasi Dua Faktor (2FA)</h2>
            <p class="text-xs text-slate-400 mt-1">
                Buka aplikasi otentikasi di ponsel Anda dan masukkan 6 digit kode yang sedang ditampilkan untuk akun <strong>{{ $user->email }}</strong>.
            </p>
        </div>

        @if($effectiveLockout > 0)
            <div id="lockout-banner" class="mb-5 p-3.5 bg-rose-950/80 border border-rose-700 rounded-xl text-xs text-rose-200">
                <div class="flex items-center space-x-2 font-bold mb-1 text-rose-300">
                    <svg class="w-4 h-4 text-rose-400 animate-spin" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Penangguhan Percobaan 2FA Aktif</span>
                </div>
                <p class="text-[11px] text-rose-300 leading-relaxed">
                    Terlalu banyak percobaan kode OTP yang keliru. Akses verifikasi dibekukan sementara selama <strong id="countdown-timer" class="font-mono text-white font-bold text-sm">{{ $effectiveLockout }}</strong> detik demi keamanan sistem.
                </p>
            </div>
        @endif

        <!-- Form Verifikasi 6 Digit OTP Utama -->
        <div id="otp-section">
            <form method="POST" action="{{ route('admin.2fa.verify') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="code" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2 text-center">
                        Kode Otentikasi (6 Digit)
                    </label>
                    <div class="relative max-w-xs mx-auto">
                        <input type="text" id="code" name="code" required maxlength="6" pattern="[0-9]*" inputmode="numeric" autocomplete="one-time-code" autofocus
                               {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                               placeholder="••••••"
                               class="w-full text-center text-3xl tracking-[0.4em] font-mono font-extrabold py-3 px-4 rounded-xl border border-slate-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/30 text-white placeholder-slate-600 transition-all {{ $effectiveLockout > 0 ? 'bg-slate-800/50 cursor-not-allowed opacity-50' : 'bg-slate-950 border-indigo-500/60' }}">
                    </div>
                    @error('code')
                        <p class="text-xs text-rose-400 font-bold mt-2 text-center">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" id="submit-btn"
                        {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                        class="w-full py-3 px-4 text-white font-bold text-sm rounded-xl transition-all flex items-center justify-center space-x-2 {{ $effectiveLockout > 0 ? 'bg-slate-700 cursor-not-allowed opacity-60' : 'bg-indigo-600 hover:bg-indigo-500 shadow-lg shadow-indigo-600/30 cursor-pointer' }}">
                    @if($effectiveLockout > 0)
                        <span>🔒 Akses Terkunci (<span id="btn-timer">{{ $effectiveLockout }}</span>s)</span>
                    @else
                        <svg class="w-4 h-4 text-indigo-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Verifikasi & Buka Panel Admin</span>
                    @endif
                </button>
            </form>

            <div class="mt-6 pt-4 border-t border-slate-800 text-center">
                <button type="button" onclick="toggleRecoverySection()" class="text-xs font-semibold text-amber-400 hover:text-amber-300 hover:underline">
                    Ponsel tidak dapat diakses? Masuk dengan Kode Pemulihan Darurat
                </button>
            </div>
        </div>

        <!-- Form Pemulihan Darurat (Emergency Recovery Code) -->
        <div id="recovery-section" style="display: none;" class="mt-4 pt-4 border-t border-slate-700 space-y-4">
            <div class="p-3 bg-amber-950/60 border border-amber-800/80 rounded-xl text-xs text-amber-200">
                <div class="font-bold mb-1 flex items-center space-x-1.5 text-amber-300">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                    <span>Autentikasi Darurat Pemulihan</span>
                </div>
                <p class="text-[11px] leading-relaxed">
                    Masukkan salah satu dari 8 kode cadangan (misal: <code>XXXXX-XXXXX</code>) yang Anda peroleh saat aktivasi 2FA. Setiap kode hanya berlaku 1 kali.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.2fa.recovery') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="recovery_code" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">
                        Kode Pemulihan Darurat
                    </label>
                    <input type="text" id="recovery_code" name="recovery_code" required
                           placeholder="CONTOH: 7K9P2-4M8NX"
                           class="w-full px-3.5 py-2.5 text-sm uppercase font-mono tracking-widest text-center border border-slate-700 rounded-xl bg-slate-950 text-amber-200 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    @error('recovery_code')
                        <p class="text-xs text-rose-400 font-bold mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between gap-3">
                    <button type="button" onclick="toggleRecoverySection()" class="text-xs text-slate-400 hover:text-slate-200">
                        ← Kembali ke OTP
                    </button>
                    <button type="submit" class="py-2.5 px-4 bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs rounded-xl shadow-md transition-all">
                        Gunakan Kode Cadangan
                    </button>
                </div>
            </form>
        </div>

        <!-- Tautan Balik ke Login Biasa -->
        <div class="mt-6 pt-4 border-t border-slate-800 flex items-center justify-between text-[11px] text-slate-400">
            <a href="{{ route('admin.login') }}" class="hover:text-slate-200 hover:underline">← Masuk dengan Akun Lain</a>
            <span class="text-slate-600">Verifikasi Dua Faktor (2FA)</span>
        </div>

    </div>
</div>

<script>
function toggleRecoverySection() {
    const otpSection = document.getElementById('otp-section');
    const recSection = document.getElementById('recovery-section');
    if (recSection.style.display === 'none') {
        recSection.style.display = 'block';
        otpSection.style.display = 'none';
    } else {
        recSection.style.display = 'none';
        otpSection.style.display = 'block';
    }
}

@if($effectiveLockout > 0)
(function() {
    let remaining = {{ $effectiveLockout }};
    const timerElem = document.getElementById('countdown-timer');
    const btnTimer = document.getElementById('btn-timer');
    const codeInput = document.getElementById('code');
    const submitBtn = document.getElementById('submit-btn');

    const interval = setInterval(function() {
        remaining--;
        if (timerElem) timerElem.textContent = remaining;
        if (btnTimer) btnTimer.textContent = remaining;

        if (remaining <= 0) {
            clearInterval(interval);
            window.location.reload();
        }
    }, 1000);
})();
@endif
</script>
@endsection
