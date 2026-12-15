@extends('layouts.app')

@section('title', 'Persetujuan Syarat & Ketentuan Keamanan')

@section('content')
@php
    $isAdmin = $user->role === 'admin';
    $isOfficer = $user->role === 'officer';
@endphp

<div class="max-w-2xl mx-auto px-4 py-12">
    <div class="rounded-2xl p-6 sm:p-8 shadow-lg relative overflow-hidden {{ $isAdmin ? 'bg-slate-900 border-2 border-slate-700 text-slate-100' : ($isOfficer ? 'bg-white border-2 border-blue-200' : 'bg-white border border-slate-200/90') }}">
        <!-- Top Accent Stripe -->
        <div class="absolute top-0 left-0 right-0 h-1.5 {{ $isAdmin ? 'bg-gradient-to-r from-indigo-500 via-rose-500 to-indigo-600' : ($isOfficer ? 'bg-gradient-to-r from-blue-600 via-cyan-500 to-blue-700' : 'bg-gradient-to-r from-primary-600 to-eco-500') }}"></div>

        <!-- Header -->
        <div class="mb-6">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <span class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full text-[11px] font-bold {{ $isAdmin ? 'bg-indigo-950 border border-indigo-700 text-indigo-300' : ($isOfficer ? 'bg-blue-100 border border-blue-200 text-blue-900' : 'bg-blue-50 border border-blue-200 text-primary-700') }}">
                    <span>{{ $roleTerms['badge'] }}</span>
                </span>
                <span class="text-[11px] font-mono {{ $isAdmin ? 'text-slate-400' : 'text-slate-500' }}">
                    Versi T&C {{ $termsConfig['current_version'] }} • {{ $termsConfig['effective_date'] }}
                </span>
            </div>

            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight {{ $isAdmin ? 'text-white' : 'text-navy-900' }}">
                {{ $roleTerms['title'] }}
            </h1>
            <p class="text-xs mt-1.5 leading-relaxed {{ $isAdmin ? 'text-slate-300' : 'text-slate-600' }}">
                {{ $roleTerms['subtitle'] }}
            </p>
        </div>

        <!-- Identitas Akun -->
        <div class="mb-6 p-3.5 rounded-xl flex items-center justify-between text-xs {{ $isAdmin ? 'bg-slate-800 border border-slate-700' : 'bg-slate-50 border border-slate-200' }}">
            <div>
                <span class="block text-[10px] uppercase tracking-wider font-bold {{ $isAdmin ? 'text-slate-400' : 'text-slate-500' }}">Akun Terautentikasi</span>
                <span class="font-bold {{ $isAdmin ? 'text-white' : 'text-navy-900' }}">{{ $user->name }}</span>
                <span class="font-mono ml-1 {{ $isAdmin ? 'text-slate-400' : 'text-slate-500' }}">({{ $user->email }})</span>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $isAdmin ? 'bg-indigo-600 text-white' : ($isOfficer ? 'bg-blue-700 text-white' : 'bg-primary-600 text-white') }}">
                {{ $user->role }}
            </span>
        </div>

        <!-- Klausul Wajib -->
        <div class="space-y-3 mb-6">
            @foreach($roleTerms['clauses'] as $clause)
                <div class="p-4 rounded-xl {{ $isAdmin ? 'bg-slate-800/70 border border-slate-700' : 'bg-slate-50 border border-slate-200/90' }}">
                    <h2 class="text-xs font-bold mb-1 {{ $isAdmin ? 'text-indigo-300' : 'text-navy-900' }}">
                        {{ $clause['title'] }}
                    </h2>
                    <p class="text-xs leading-relaxed {{ $isAdmin ? 'text-slate-300' : 'text-slate-600' }}">
                        {{ $clause['body'] }}
                    </p>
                </div>
            @endforeach
        </div>

        <!-- Form Persetujuan -->
        <form method="POST" action="{{ route('terms.accept') }}" class="space-y-4">
            @csrf

            <div class="p-4 rounded-xl {{ $isAdmin ? 'bg-indigo-950/60 border border-indigo-800' : 'bg-blue-50/70 border border-blue-200' }}">
                <label class="flex items-start space-x-3 cursor-pointer">
                    <input type="checkbox" id="terms_agreement" name="terms_agreement" value="1" required
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <span class="text-xs leading-relaxed {{ $isAdmin ? 'text-slate-200' : 'text-slate-700' }}">
                        <strong>{{ $roleTerms['checkbox'] }}</strong>
                        <span class="block mt-1 text-[11px] {{ $isAdmin ? 'text-slate-400' : 'text-slate-500' }}">
                            Baca dokumen lengkap:
                            <a href="{{ route('terms.show') }}" target="_blank" class="underline font-semibold {{ $isAdmin ? 'text-indigo-300' : 'text-primary-700' }}">Syarat & Ketentuan</a>
                            serta
                            <a href="{{ route('privacy.show') }}" target="_blank" class="underline font-semibold {{ $isAdmin ? 'text-indigo-300' : 'text-primary-700' }}">Kebijakan Privasi</a>.
                        </span>
                    </span>
                </label>

                @error('terms_agreement')
                    <p class="mt-2 text-xs font-semibold text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full py-3 px-4 text-white font-bold text-sm rounded-xl transition-all {{ $isAdmin ? 'bg-indigo-600 hover:bg-indigo-500 shadow-lg shadow-indigo-600/30' : ($isOfficer ? 'bg-blue-700 hover:bg-blue-800 shadow-md shadow-blue-700/20' : 'bg-primary-600 hover:bg-primary-700 shadow-md shadow-primary-500/20') }}">
                Setujui & Lanjutkan ke Sistem
            </button>
        </form>

        <!-- Logout Alternatif -->
        <div class="mt-5 pt-4 border-t {{ $isAdmin ? 'border-slate-800' : 'border-slate-100' }} flex items-center justify-between text-xs">
            <span class="{{ $isAdmin ? 'text-slate-400' : 'text-slate-500' }}">Tidak setuju dengan ketentuan?</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="font-bold text-rose-500 hover:underline">
                    Keluar dari Akun
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
