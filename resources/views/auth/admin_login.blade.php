@extends('layouts.app')

@section('title', ' Otoritas Akses Utama Sistem')

@section('content')
@php
    $effectiveLockout = (int) ($lockoutSeconds ?? session('lockout_seconds') ?? 0);
@endphp
<div class="max-w-md mx-auto px-4 py-12">
    <div class="bg-slate-900 border-2 border-slate-700/80 rounded-2xl p-6 sm:p-8 shadow-2xl relative overflow-hidden text-slate-100">
        
        <!-- Top Security Stripe Crimson Red / Indigo -->
        <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-indigo-500 via-rose-500 to-indigo-600"></div>

        <!-- Header Form -->
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-slate-800 border border-slate-700 text-indigo-400 flex items-center justify-center mx-auto mb-3 shadow-inner">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                </svg>
            </div>
            <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-indigo-950 border border-indigo-700/60 text-indigo-300 text-[11px] font-bold mb-2">
                <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                <span>Portal Administrator Sistem Utama</span>
            </div>
            <h2 class="text-xl font-extrabold text-white tracking-tight">Portal Keamanan Admin</h2>
            <p class="text-xs text-slate-400 mt-1">Portal masuk administrator sistem.</p>
        </div>

        @if($effectiveLockout > 0)
            <div id="lockout-banner" class="mb-5 p-3.5 bg-rose-950/80 border border-rose-700 rounded-xl text-xs text-rose-200">
                <div class="flex items-center space-x-2 font-bold mb-1 text-rose-300">
                    <svg class="w-4 h-4 text-rose-400 animate-spin" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Brute-Force Device Lockout Aktif</span>
                </div>
                <p class="text-[11px] text-rose-300 leading-relaxed">
                    Peringatan Keamanan: Terdeteksi 3x kegagalan berturut-turut dari perangkat ini. Portal dibekukan sementara selama <strong id="countdown-timer" class="font-mono text-white font-bold text-sm">{{ $effectiveLockout }}</strong> detik.
                </p>
            </div>
        @endif

        <!-- Form Login Administrator -->
        <form method="POST" action="{{ route('admin.login') }}" autocomplete="off" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Email Administrator</label>
                <input type="email" id="email" name="email" required autofocus
                       autocomplete="username" autocapitalize="off" spellcheck="false"
                       {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                       placeholder="admin@domain.go.id"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-white placeholder-slate-500 transition-all font-mono {{ $effectiveLockout > 0 ? 'bg-slate-800/50 cursor-not-allowed opacity-50' : 'bg-slate-800' }}">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-bold text-slate-300 uppercase tracking-wider">Kunci Otoritas (Sandi)</label>
                </div>
                <input type="password" id="password" name="password" required
                       autocomplete="new-password"
                       {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                       placeholder="••••••••"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-white placeholder-slate-500 transition-all {{ $effectiveLockout > 0 ? 'bg-slate-800/50 cursor-not-allowed opacity-50' : 'bg-slate-800' }}">
            </div>

            <button type="submit" id="submit-btn"
                    {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                    class="w-full py-3 px-4 text-white font-bold text-sm rounded-xl transition-all mt-2 flex items-center justify-center space-x-2 {{ $effectiveLockout > 0 ? 'bg-slate-700 cursor-not-allowed opacity-60' : 'bg-indigo-600 hover:bg-indigo-500 shadow-lg shadow-indigo-600/30 cursor-pointer' }}">
                @if($effectiveLockout > 0)
                    <span id="btn-text">🔒 Portal Dibekukan (<span id="btn-timer">{{ $effectiveLockout }}</span>s)</span>
                @else
                    <svg class="w-4 h-4 text-indigo-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2.25 2.25 0 002.25-2.25v-6a2.25 2.25 0 00-2.25-2.25H6a2.25 2.25 0 00-2.25 2.25v6A2.25 2.25 0 006 21zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>Autentikasi Administrator</span>
                @endif
            </button>
        </form>

        <!-- Tautan Balik -->
        <div class="mt-5 pt-4 border-t border-slate-800 flex items-center justify-between text-[11px] text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-slate-200 hover:underline">← Ke Beranda Publik</a>
            <div class="space-x-2">
                <a href="{{ route('login') }}" class="text-primary-400 hover:underline">Portal Warga</a>
                <span>•</span>
                <a href="{{ route('officer.login') }}" class="text-blue-400 hover:underline">Portal Petugas</a>
            </div>
        </div>

    </div>
</div>

<script>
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
                banner.className = 'mb-5 p-3.5 bg-emerald-950/80 border border-emerald-700 rounded-xl text-xs text-emerald-200';
                banner.innerHTML = '<span class="font-bold">✓ Cooldown selesai.</span> Silakan lakukan autentikasi kembali.';
            }

            if (emailInput) {
                emailInput.removeAttribute('disabled');
                emailInput.classList.remove('bg-slate-800/50', 'cursor-not-allowed', 'opacity-50');
                emailInput.classList.add('bg-slate-800');
            }

            if (passwordInput) {
                passwordInput.removeAttribute('disabled');
                passwordInput.classList.remove('bg-slate-800/50', 'cursor-not-allowed', 'opacity-50');
                passwordInput.classList.add('bg-slate-800');
            }

            if (submitBtn) {
                submitBtn.removeAttribute('disabled');
                submitBtn.className = 'w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-600/30 transition-all mt-2 flex items-center justify-center space-x-2 cursor-pointer';
                submitBtn.innerHTML = '<svg class="w-4 h-4 text-indigo-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2.25 2.25 0 002.25-2.25v-6a2.25 2.25 0 00-2.25-2.25H6a2.25 2.25 0 00-2.25 2.25v6A2.25 2.25 0 006 21zm10-10V7a4 4 0 00-8 0v4h8z"/></svg><span>Autentikasi Administrator</span>';
            }
        }
    }, 1000);
}
</script>
@endsection
