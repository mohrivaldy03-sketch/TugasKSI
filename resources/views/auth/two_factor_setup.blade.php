@extends('layouts.app')

@section('title', 'Inisialisasi Two-Factor Authentication (2FA) - Administrator')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-12">
    <div class="bg-slate-900 border-2 border-slate-700/80 rounded-2xl p-6 sm:p-8 shadow-2xl relative overflow-hidden text-slate-100">
        
        <!-- Top Security Stripe -->
        <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-emerald-500 via-indigo-500 to-primary-500"></div>

        <!-- Header -->
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-slate-800 border border-slate-700 text-emerald-400 flex items-center justify-center mx-auto mb-3 shadow-inner">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
            </div>
            <div class="inline-flex items-center space-x-1.5 px-3 py-0.5 rounded-full bg-emerald-950 border border-emerald-700/60 text-emerald-300 text-[11px] font-bold mb-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Autentikasi Dua Faktor (2FA)</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight">Setup Two-Factor Authentication (2FA)</h2>
            <p class="text-xs text-slate-400 mt-1 max-w-md mx-auto">
                Tingkatkan keamanan akun Administrator <strong>{{ $user->email }}</strong> dengan menambahkan faktor autentikasi kedua berbasis waktu (TOTP RFC 6238).
            </p>
        </div>

        <div class="space-y-6">
            
            <!-- Langkah 1: Pindai QR Code / Input Kunci -->
            <div class="bg-slate-800/90 border border-slate-700 rounded-xl p-5">
                <div class="flex items-center space-x-2 font-bold text-sm text-indigo-300 mb-3">
                    <span class="w-6 h-6 rounded-full bg-indigo-900 border border-indigo-700 text-indigo-200 text-xs flex items-center justify-center">1</span>
                    <span>Tautkan Aplikasi Otentikasi di Ponsel Anda</span>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed mb-4">
                    Buka aplikasi <strong>Google Authenticator</strong>, <strong>Microsoft Authenticator</strong>, atau <strong>Authy</strong> di ponsel Anda, lalu pilih <em>Pindai Kode QR</em> atau <em>Masukkan Kunci Penyiapan</em>.
                </p>

                <div class="flex flex-col sm:flex-row items-center gap-6 justify-center bg-slate-900/90 p-4 rounded-xl border border-slate-700/60">
                    <!-- QR Code Visual -->
                    <div class="p-2 bg-white rounded-xl shadow-md border border-slate-300 flex-shrink-0">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data={{ urlencode($qrCodeUrl) }}" 
                             alt="QR Code 2FA" 
                             class="w-36 h-36 object-contain"
                             onerror="this.style.display='none'; document.getElementById('qr-fallback').style.display='block';">
                        <div id="qr-fallback" style="display:none;" class="w-36 h-36 flex flex-col items-center justify-center text-center p-2 text-slate-700 text-[10px]">
                            <span>(Gunakan Kunci Penyiapan Manual di Bawah)</span>
                        </div>
                    </div>

                    <!-- Kunci Manual -->
                    <div class="text-xs text-slate-300 space-y-2 flex-1">
                        <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Kunci Penyiapan Manual (Secret Key):</span>
                        <div class="p-2.5 bg-slate-950 border border-slate-700 rounded-lg flex items-center justify-between gap-2">
                            <span id="secret-key-text" class="font-mono text-sm text-indigo-300 tracking-wider font-bold select-all break-all">{{ $secret }}</span>
                            <button type="button" onclick="copySecretKey()" class="px-2.5 py-1 text-[11px] font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-600 rounded-md transition-colors flex-shrink-0">
                                Salin
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-400 leading-normal">
                            Nama Akun: <span class="font-mono text-slate-300">{{ $user->email }}</span><br>
                            Tipe Kunci: <span class="font-mono text-slate-300">Berdasarkan Waktu (Time-based / 30 Detik)</span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Langkah 2: Kode Pemulihan Darurat -->
            <div class="bg-slate-800/90 border border-slate-700 rounded-xl p-5">
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center space-x-2 font-bold text-sm text-amber-300">
                        <span class="w-6 h-6 rounded-full bg-amber-950 border border-amber-700 text-amber-300 text-xs flex items-center justify-center">2</span>
                        <span>Simpan Kode Pemulihan Darurat (Emergency Recovery Codes)</span>
                    </div>
                    <button type="button" onclick="copyAllRecoveryCodes()" class="text-[11px] font-semibold text-amber-300 hover:text-amber-200 underline">
                        Salin Semua Kode
                    </button>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed mb-3">
                    Jika ponsel Anda hilang, rusak, atau tidak dapat diakses, setiap kode darurat di bawah ini dapat digunakan <strong>satu kali</strong> untuk masuk ke akun Anda.
                </p>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 bg-slate-950 p-3 rounded-xl border border-slate-700/80 font-mono text-xs text-center text-amber-200 select-all">
                    @foreach($recoveryCodes as $code)
                        <div class="p-1.5 bg-slate-900 border border-slate-800 rounded font-bold">{{ $code }}</div>
                    @endforeach
                </div>
            </div>

            <!-- Langkah 3: Konfirmasi 6 Digit Kode Pertama -->
            <div class="bg-slate-800/90 border-2 border-indigo-500/50 rounded-xl p-5 shadow-lg">
                <div class="flex items-center space-x-2 font-bold text-sm text-white mb-2">
                    <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs flex items-center justify-center">3</span>
                    <span>Verifikasi & Aktifkan Lapisan Keamanan 2FA</span>
                </div>
                <p class="text-xs text-slate-300 mb-4">
                    Masukkan 6 digit kode yang sedang tampil di aplikasi otentikasi ponsel Anda untuk menguji dan meresmikan aktivasi 2FA:
                </p>

                <form method="POST" action="{{ route('admin.2fa.confirm') }}" class="space-y-4">
                    @csrf
                    <div>
                        <div class="relative max-w-xs mx-auto">
                            <input type="text" name="code" id="code" required maxlength="6" pattern="[0-9]*" inputmode="numeric" autocomplete="one-time-code" autofocus
                                   placeholder="000000"
                                   class="w-full text-center text-2xl tracking-[0.5em] font-mono font-extrabold py-3 px-4 bg-slate-950 border-2 border-indigo-500 rounded-xl text-white focus:outline-none focus:ring-4 focus:ring-indigo-500/30">
                        </div>
                        @error('code')
                            <p class="text-xs text-rose-400 font-bold mt-2 text-center">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                        <a href="{{ route('admin.login') }}" class="text-xs text-slate-400 hover:text-slate-200">
                            ← Batalkan & Kembali ke Login
                        </a>
                        <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs rounded-xl shadow-lg shadow-emerald-600/30 transition-all inline-flex items-center justify-center space-x-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            <span>Verifikasi & Aktifkan 2FA</span>
                        </button>
                    </div>
                </form>
            </div>

        </div>

    </div>
</div>

<script>
function copySecretKey() {
    const text = document.getElementById('secret-key-text').innerText.trim();
    navigator.clipboard.writeText(text).then(() => {
        alert('Kunci Penyiapan (Secret Key) berhasil disalin ke clipboard!');
    });
}

function copyAllRecoveryCodes() {
    const codes = {!! json_encode($recoveryCodes) !!};
    const text = codes.join("\n");
    navigator.clipboard.writeText(text).then(() => {
        alert('8 Kode Pemulihan Darurat berhasil disalin ke clipboard! Simpan di tempat yang aman.');
    });
}
</script>
@endsection
