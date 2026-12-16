@extends('layouts.app')

@section('title', 'Portal Masuk Warga - Pelayanan Pengaduan Lingkungan')

@section('content')
@php
    $effectiveLockout = (int) ($lockoutSeconds ?? session('lockout_seconds') ?? 0);
    $effectiveStrike = (int) ($lockoutStrikeLevel ?? session('lockout_strike_level') ?? 0);
@endphp
<div class="max-w-md mx-auto px-4 py-12">
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-sm">

        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-primary-700 to-primary-500 text-white flex items-center justify-center mx-auto mb-3 shadow-md shadow-primary-500/20">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                </svg>
            </div>
            <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 text-[11px] font-semibold mb-2">
                <span>Portal Pelayanan Masyarakat & Pelapor</span>
            </div>
            <h2 class="text-xl font-bold text-navy-900 tracking-tight">Portal Masuk Warga</h2>
            <p class="text-xs text-slate-500 mt-1">Masuk dengan akun warga untuk membuat pengaduan resmi dan memantau progres perbaikan.</p>
        </div>

        @if(session('redirect_portal'))
            <div class="mb-5 p-3.5 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-900">
                <div class="font-bold mb-1">Pemberitahuan Akses:</div>
                <p class="text-[11px] text-amber-800">Akun Anda memiliki portal yang sesuai:</p>
                <a href="{{ session('redirect_portal.url') }}" class="inline-flex items-center space-x-1 font-bold text-primary-700 hover:underline mt-2">
                    <span>Menuju {{ session('redirect_portal.name') }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </a>
            </div>
        @endif

        @if($effectiveLockout > 0)
            <div id="lockout-banner" class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900">
                <div class="flex items-center space-x-2 font-bold mb-1">
                    <svg class="w-4 h-4 text-rose-600 animate-spin" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Penangguhan Perangkat (Brute-Force Device Lockout)</span>
                </div>
                <p class="text-[11px] text-rose-800 leading-relaxed">
                    Terlalu banyak percobaan gagal. Akses masuk <strong>dikunci sementara</strong>. Coba lagi dalam <strong id="countdown-timer" class="font-mono text-rose-950 font-bold text-sm">{{ $effectiveLockout }}</strong> detik.
                    @if($effectiveStrike > 1)
                        <span class="block mt-1 font-semibold text-rose-700">Eskalasi Penguncian Tahap {{ $effectiveStrike }} (durasi kunci meningkat karena percobaan gagal berulang).</span>
                    @endif
                </p>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" autocomplete="off" class="space-y-4">
            @csrf
            <input type="hidden" name="redirect" value="{{ $redirect ?? route('home') }}">

            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email Warga</label>
                <input type="email" id="email" name="email" required autofocus
                       autocomplete="username" autocapitalize="off" spellcheck="false"
                       {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                       placeholder="nama@email.com"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 transition-all {{ $effectiveLockout > 0 ? 'bg-slate-100 cursor-not-allowed text-slate-400' : 'bg-slate-50' }}">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Kata Sandi</label>
                </div>
                <input type="password" id="password" name="password" required
                       autocomplete="new-password"
                       {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                       placeholder="••••••••"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 transition-all {{ $effectiveLockout > 0 ? 'bg-slate-100 cursor-not-allowed text-slate-400' : 'bg-slate-50' }}">
            </div>

            @include('partials.turnstile', ['action' => 'login_citizen', 'theme' => 'light'])

            <button type="submit" id="submit-btn"
                    {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                    class="w-full py-3 px-4 text-white font-bold text-sm rounded-xl transition-all mt-2 flex items-center justify-center space-x-2 {{ $effectiveLockout > 0 ? 'bg-slate-400 cursor-not-allowed opacity-80' : 'bg-primary-600 hover:bg-primary-700 shadow-md shadow-primary-500/20 cursor-pointer' }}">
                @if($effectiveLockout > 0)
                    <span id="btn-text">🔒 Akses Terkunci (<span id="btn-timer">{{ $effectiveLockout }}</span>s)</span>
                @else
                    Masuk sebagai Warga
                @endif
            </button>
            <p class="text-[11px] text-slate-500 text-center pt-1">
                Keamanan 2 Langkah: setelah sandi cocok, kode OTP 6 digit akan dikirim ke email Anda.
            </p>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-600">
            Belum memiliki akun warga?
            <a href="{{ route('register', ['redirect' => $redirect ?? route('reports.create')]) }}" class="font-bold text-primary-600 hover:underline">
                Daftar Akun Baru
            </a>
        </div>

        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
            <span>Bukan warga umum?</span>
            <div class="space-x-2">
                <a href="{{ route('officer.login') }}" class="font-semibold text-blue-700 hover:underline">Portal Petugas</a>
                <span>•</span>
                <a href="{{ route('admin.login') }}" class="font-semibold text-slate-800 hover:underline">Portal Administrator</a>
            </div>
        </div>

    </div>
</div>

<script nonce="{{ $cspNonce }}">
let remainingSeconds = {{ $effectiveLockout }};
const timerEl = document.getElementById('countdown-timer');
const btnTimerEl = document.getElementById('btn-timer');
const submitBtn = document.getElementById('submit-btn');
const emailInput = document.getElementById('email');
const passwordInput = document.getElementById('password');

if (remainingSeconds > 0) {
    const lockoutInterval = setInterval(() => {
        remainingSeconds--;
        if (timerEl) timerEl.textContent = remainingSeconds;
        if (btnTimerEl) btnTimerEl.textContent = remainingSeconds;

        if (remainingSeconds <= 0) {
            clearInterval(lockoutInterval);

            const banner = document.getElementById('lockout-banner');
            if (banner) {
                banner.className = 'mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-xs text-emerald-900';
                banner.innerHTML = '<span class="font-bold">✓ Masa penangguhan perangkat telah selesai.</span> Silakan coba masuk kembali sekarang.';
            }

            if (emailInput) {
                emailInput.removeAttribute('disabled');
                emailInput.classList.remove('bg-slate-100', 'cursor-not-allowed', 'text-slate-400');
                emailInput.classList.add('bg-slate-50');
            }

            if (passwordInput) {
                passwordInput.removeAttribute('disabled');
                passwordInput.classList.remove('bg-slate-100', 'cursor-not-allowed', 'text-slate-400');
                passwordInput.classList.add('bg-slate-50');
            }

            if (submitBtn) {
                submitBtn.removeAttribute('disabled');
                submitBtn.className = 'w-full py-3 px-4 bg-primary-600 hover:bg-primary-700 text-white font-bold text-sm rounded-xl shadow-md shadow-primary-500/20 transition-all mt-2 cursor-pointer';
                submitBtn.innerHTML = 'Masuk sebagai Warga';
            }
        }
    }, 1000);
}
</script>
@endsection
