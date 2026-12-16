@extends('layouts.app')

@section('title', 'Portal Petugas Lapangan - Ruang Penanganan Operasional')

@section('content')
@php
    $effectiveLockout = (int) ($lockoutSeconds ?? session('lockout_seconds') ?? 0);
    $effectiveStrike = (int) ($lockoutStrikeLevel ?? session('lockout_strike_level') ?? 0);
@endphp
<div class="max-w-md mx-auto px-4 py-12">
    <div class="bg-white border-2 border-blue-200/90 rounded-2xl p-6 sm:p-8 shadow-md shadow-blue-500/5 relative overflow-hidden">

        <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-blue-600 via-cyan-500 to-blue-700"></div>

        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-blue-700 to-cyan-600 text-white flex items-center justify-center mx-auto mb-3 shadow-md shadow-blue-600/25">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-7.5-6H19.5A2.25 2.25 0 0121.75 6v12a2.25 2.25 0 01-2.25 2.25H4.5A2.25 2.25 0 012.25 18V6A2.25 2.25 0 014.5 3.75z" />
                </svg>
            </div>
            <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-blue-100/80 border border-blue-300 text-blue-900 text-[11px] font-bold mb-2">
                <span>Portal Operasional Petugas Lapangan</span>
            </div>
            <h2 class="text-xl font-extrabold text-navy-900 tracking-tight">Portal Operasional Petugas</h2>
            <p class="text-xs text-slate-600 mt-1">Area otorisasi staf dinas kebersihan dan infrastruktur lingkungan untuk eksekusi aduan warga.</p>
        </div>

        @if(session('redirect_portal'))
            <div class="mb-5 p-3.5 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-900">
                <div class="font-bold mb-1">Pemberitahuan Akses:</div>
                <p class="text-[11px] text-amber-800">{{ session('redirect_portal.name') }} adalah portal yang sesuai untuk akun Anda:</p>
                <a href="{{ session('redirect_portal.url') }}" class="inline-flex items-center space-x-1 font-bold text-primary-700 hover:underline mt-2">
                    <span>Beralih ke {{ session('redirect_portal.name') }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </a>
            </div>
        @endif

        @if($effectiveLockout > 0)
            <div id="lockout-banner" class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900">
                <div class="flex items-center space-x-2 font-bold mb-1">
                    <svg class="w-4 h-4 text-rose-600 animate-spin" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Akses Sementara Dikunci</span>
                </div>
                <p class="text-[11px] text-rose-800 leading-relaxed">
                    Terlalu banyak percobaan gagal. Portal operasional <strong>dikunci sementara</strong>. Coba lagi dalam <strong id="countdown-timer" class="font-mono text-rose-950 font-bold text-sm">{{ $effectiveLockout }}</strong> detik.
                    @if($effectiveStrike > 1)
                        <span class="block mt-1 font-semibold text-rose-700">Eskalasi Penguncian Tahap {{ $effectiveStrike }} (durasi kunci meningkat karena percobaan gagal berulang).</span>
                    @endif
                </p>
            </div>
        @endif

        <form method="POST" action="{{ route('officer.login') }}" autocomplete="off" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email Kedinasan Petugas</label>
                <input type="email" id="email" name="email" required autofocus
                       autocomplete="username" autocapitalize="off" spellcheck="false"
                       {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                       placeholder="email@instansi.go.id"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-mono {{ $effectiveLockout > 0 ? 'bg-slate-100 cursor-not-allowed text-slate-400' : 'bg-slate-50' }}">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Kata Sandi Kedinasan</label>
                </div>
                <input type="password" id="password" name="password" required
                       autocomplete="new-password"
                       {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                       placeholder="••••••••"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all {{ $effectiveLockout > 0 ? 'bg-slate-100 cursor-not-allowed text-slate-400' : 'bg-slate-50' }}">
            </div>

            @include('partials.turnstile', ['action' => 'login_officer', 'theme' => 'light'])

            <button type="submit" id="submit-btn"
                    {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                    class="w-full py-3 px-4 text-white font-bold text-sm rounded-xl transition-all mt-2 flex items-center justify-center space-x-2 {{ $effectiveLockout > 0 ? 'bg-slate-400 cursor-not-allowed opacity-80' : 'bg-blue-700 hover:bg-blue-800 shadow-md shadow-blue-700/25 cursor-pointer' }}">
                @if($effectiveLockout > 0)
                    <span id="btn-text">🔒 Akses Terkunci (<span id="btn-timer">{{ $effectiveLockout }}</span>s)</span>
                @else
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                    <span>Masuk Ruang Eksekusi Petugas</span>
                @endif
            </button>
            <p class="text-[11px] text-slate-500 text-center pt-1">
                Keamanan 2 Langkah: kode OTP 6 digit akan dikirim ke email petugas setelah sandi diverifikasi.
            </p>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
            <a href="{{ route('home') }}" class="hover:underline">← Kembali ke Beranda</a>
            <div class="space-x-2">
                <a href="{{ route('login') }}" class="text-primary-600 hover:underline">Portal Warga</a>
                <span>•</span>
                <a href="{{ route('admin.login') }}" class="text-slate-800 hover:underline">Portal Admin</a>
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
                banner.innerHTML = '<span class="font-bold">✓ Masa penangguhan perangkat selesai.</span> Silakan coba masuk kembali.';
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
                submitBtn.className = 'w-full py-3 px-4 bg-blue-700 hover:bg-blue-800 text-white font-bold text-sm rounded-xl shadow-md shadow-blue-700/25 transition-all mt-2 cursor-pointer flex items-center justify-center space-x-2';
                submitBtn.innerHTML = '<svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg><span>Masuk Ruang Eksekusi Petugas</span>';
            }
        }
    }, 1000);
}
</script>
@endsection
