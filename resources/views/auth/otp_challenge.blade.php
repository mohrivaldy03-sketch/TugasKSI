@extends('layouts.app')

@section('title', 'Verifikasi Kode OTP Email - Portal Lapor Lingkungan')

@section('content')
@php
    $effectiveLockout = (int) ($lockoutSeconds ?? session('lockout_seconds') ?? 0);
    $effectiveStrike = (int) ($lockoutStrikeLevel ?? session('lockout_strike_level') ?? 0);
    $isOfficer = ($portal ?? 'citizen') === 'officer';
    $isRegister = ($type ?? 'login') === 'register';
    $expiresInSec = max(0, (int) ($expiresIn ?? 0));
    $resendCooldownSec = max(0, (int) ($resendCooldown ?? 0));
    $remainingResendsCount = max(0, (int) ($remainingResends ?? 0));
@endphp

<div class="max-w-md mx-auto px-4 py-12">
    <div class="bg-white border-2 {{ $isOfficer ? 'border-blue-200/90 shadow-md shadow-blue-500/5' : 'border-slate-200/90 shadow-sm' }} rounded-2xl p-6 sm:p-8 relative overflow-hidden">

        <div class="absolute top-0 left-0 right-0 h-1.5 {{ $isOfficer ? 'bg-gradient-to-r from-blue-600 via-cyan-500 to-blue-700' : 'bg-gradient-to-r from-primary-700 via-blue-500 to-primary-600' }}"></div>

        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl {{ $isOfficer ? 'bg-gradient-to-tr from-blue-700 to-cyan-600 shadow-blue-600/25' : 'bg-gradient-to-tr from-primary-700 to-primary-500 shadow-primary-500/20' }} text-white flex items-center justify-center mx-auto mb-3 shadow-md">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                </svg>
            </div>

            <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full {{ $isOfficer ? 'bg-blue-100/80 border border-blue-300 text-blue-900' : 'bg-blue-50 border border-blue-200 text-blue-700' }} text-[11px] font-bold mb-2">
                <span>Verifikasi Keamanan OTP Email</span>
            </div>

            <h2 class="text-xl font-extrabold text-navy-900 tracking-tight">
                {{ $isRegister ? 'Verifikasi Email Pendaftaran' : 'Masukkan Kode OTP Email' }}
            </h2>
            <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                Kode verifikasi 6 digit untuk <strong>{{ $purposeLabel }}</strong> telah dikirim ke email
                <strong class="font-mono text-navy-900">{{ $maskedEmail }}</strong>.
                Periksa kotak masuk Gmail (atau folder Spam/Promosi).
            </p>
        </div>

        @if($effectiveLockout > 0)
            <div id="otp-lockout-banner" class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900">
                <div class="flex items-center space-x-2 font-bold mb-1">
                    <svg class="w-4 h-4 text-rose-600 animate-spin" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Verifikasi OTP Dibekukan Sementara</span>
                </div>
                <p class="text-[11px] text-rose-800 leading-relaxed">
                    Terlalu banyak percobaan kode OTP yang keliru. Silakan coba lagi dalam
                    <strong id="otp-lockout-timer" class="font-mono text-rose-950 font-bold text-sm">{{ $effectiveLockout }}</strong> detik.
                    @if($effectiveStrike > 1)
                        <span class="block mt-1 font-semibold text-rose-700">Eskalasi Penguncian Tahap {{ $effectiveStrike }} (Progressive Lockout).</span>
                    @endif
                </p>
            </div>
        @endif

        <form method="POST" action="{{ route('auth.otp.verify') }}" autocomplete="off" class="space-y-4">
            @csrf

            <div>
                <label for="code" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2 text-center">
                    Kode OTP 6 Digit
                </label>
                <div class="relative max-w-xs mx-auto">
                    <input type="text" id="code" name="code" required maxlength="6"
                           pattern="[0-9]*" inputmode="numeric" autocomplete="one-time-code" autofocus
                           {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                           placeholder="••••••"
                           class="w-full text-center text-3xl tracking-[0.4em] font-mono font-extrabold py-3 px-4 rounded-xl border transition-all focus:outline-none focus:ring-4 {{ $effectiveLockout > 0 ? 'bg-slate-100 border-slate-300 text-slate-400 cursor-not-allowed' : ($isOfficer ? 'bg-slate-50 border-blue-400 text-navy-900 focus:ring-blue-500/20 focus:border-blue-600' : 'bg-slate-50 border-primary-400 text-navy-900 focus:ring-primary-500/20 focus:border-primary-600') }}">
                </div>
                @error('code')
                    <p class="text-xs text-rose-600 font-bold mt-2 text-center">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between text-[11px] text-slate-500 bg-slate-50 border border-slate-200/80 rounded-xl px-3.5 py-2.5">
                <span>Masa berlaku kode:</span>
                <span id="otp-expiry-display" class="font-mono font-bold {{ $expiresInSec > 0 ? 'text-navy-900' : 'text-rose-600' }}">
                    @if($expiresInSec > 0)
                        {{ sprintf('%02d:%02d', intdiv($expiresInSec, 60), $expiresInSec % 60) }}
                    @else
                        Kedaluwarsa
                    @endif
                </span>
            </div>

            <button type="submit" id="otp-submit-btn"
                    {{ $effectiveLockout > 0 ? 'disabled' : '' }}
                    class="w-full py-3 px-4 text-white font-bold text-sm rounded-xl transition-all flex items-center justify-center space-x-2 {{ $effectiveLockout > 0 ? 'bg-slate-400 cursor-not-allowed opacity-80' : ($isOfficer ? 'bg-blue-700 hover:bg-blue-800 shadow-md shadow-blue-700/25 cursor-pointer' : 'bg-primary-600 hover:bg-primary-700 shadow-md shadow-primary-500/20 cursor-pointer') }}">
                @if($effectiveLockout > 0)
                    <span id="otp-btn-text">Akses Terkunci (<span id="otp-btn-timer">{{ $effectiveLockout }}</span>s)</span>
                @else
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ $isRegister ? 'Verifikasi & Aktifkan Akun' : 'Verifikasi & Masuk' }}</span>
                @endif
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-100 text-center space-y-2.5">
            <form method="POST" action="{{ route('auth.otp.resend') }}" id="otp-resend-form">
                @csrf
                <button type="submit" id="otp-resend-btn"
                        {{ ($resendCooldownSec > 0 || $remainingResendsCount <= 0 || $effectiveLockout > 0) ? 'disabled' : '' }}
                        class="text-xs font-bold transition-colors {{ ($resendCooldownSec > 0 || $remainingResendsCount <= 0 || $effectiveLockout > 0) ? 'text-slate-400 cursor-not-allowed' : 'text-primary-600 hover:text-primary-700 hover:underline cursor-pointer' }}">
                    @if($remainingResendsCount <= 0)
                        Batas kirim ulang kode OTP tercapai
                    @elseif($resendCooldownSec > 0)
                        Kirim Ulang Kode OTP (<span id="resend-timer">{{ $resendCooldownSec }}</span>s)
                    @else
                        Kirim Ulang Kode OTP ke Gmail
                    @endif
                </button>
            </form>
            <p class="text-[11px] text-slate-400">
                Sisa kuota kirim ulang: <strong class="text-slate-600">{{ $remainingResendsCount }}/{{ $maxResends }}</strong> • Jangan bagikan kode OTP kepada siapa pun.
            </p>
        </div>

        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
            <a href="{{ $backUrl }}" class="hover:text-navy-900 hover:underline">← Kembali</a>
            <span>Perlindungan OTP 6 Digit</span>
        </div>

    </div>
</div>

<script nonce="{{ $cspNonce }}">
(function () {
    const codeInput = document.getElementById('code');
    if (codeInput) {
        codeInput.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
        });
    }

    let lockoutRemaining = {{ $effectiveLockout }};
    if (lockoutRemaining > 0) {
        const timerEl = document.getElementById('otp-lockout-timer');
        const btnTimerEl = document.getElementById('otp-btn-timer');
        const lockoutInterval = setInterval(function () {
            lockoutRemaining--;
            if (timerEl) timerEl.textContent = String(Math.max(0, lockoutRemaining));
            if (btnTimerEl) btnTimerEl.textContent = String(Math.max(0, lockoutRemaining));
            if (lockoutRemaining <= 0) {
                clearInterval(lockoutInterval);
                window.location.reload();
            }
        }, 1000);
    }

    let expiryRemaining = {{ $expiresInSec }};
    const expiryEl = document.getElementById('otp-expiry-display');
    if (expiryRemaining > 0 && expiryEl) {
        const expiryInterval = setInterval(function () {
            expiryRemaining--;
            if (expiryRemaining <= 0) {
                clearInterval(expiryInterval);
                expiryEl.textContent = 'Kedaluwarsa';
                expiryEl.classList.remove('text-navy-900');
                expiryEl.classList.add('text-rose-600');
                return;
            }
            const mins = String(Math.floor(expiryRemaining / 60)).padStart(2, '0');
            const secs = String(expiryRemaining % 60).padStart(2, '0');
            expiryEl.textContent = mins + ':' + secs;
        }, 1000);
    }

    let resendRemaining = {{ $resendCooldownSec }};
    const canResendQuota = {{ $remainingResendsCount > 0 ? 'true' : 'false' }};
    const isLocked = {{ $effectiveLockout > 0 ? 'true' : 'false' }};
    const resendBtn = document.getElementById('otp-resend-btn');
    const resendTimerEl = document.getElementById('resend-timer');

    if (resendRemaining > 0 && canResendQuota && !isLocked && resendBtn) {
        const resendInterval = setInterval(function () {
            resendRemaining--;
            if (resendTimerEl) resendTimerEl.textContent = String(Math.max(0, resendRemaining));
            if (resendRemaining <= 0) {
                clearInterval(resendInterval);
                resendBtn.removeAttribute('disabled');
                resendBtn.className = 'text-xs font-bold text-primary-600 hover:text-primary-700 hover:underline cursor-pointer transition-colors';
                resendBtn.textContent = 'Kirim Ulang Kode OTP ke Gmail';
            }
        }, 1000);
    }
})();
</script>
@endsection
