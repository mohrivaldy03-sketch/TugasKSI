@extends('layouts.app')

@section('title', 'Tiket #' . $report->ticket_number . ' - ' . $report->title)

@section('content')
@php
    $statusMeta = $report->getStatusMeta();
    $reporterDisplay = $report->is_anonymous ? 'Warga Terverifikasi (Identitas Dilindungi)' : $report->user->name;
@endphp

<div class="max-w-6xl mx-auto px-4 py-10">
    
    <!-- Top Action Breadcrumbs -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 pb-4">
        <div class="flex items-center space-x-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">
            <a href="{{ route('home') }}" class="hover:text-primary-600">Beranda</a>
            <span>/</span>
            <span>Berkas Pengaduan</span>
            <span>/</span>
            <span class="text-navy-900 font-mono font-bold">#{{ $report->ticket_number }}</span>
        </div>
        <div class="flex items-center space-x-2">
            <button type="button" onclick="window.print()" class="px-3.5 py-2 text-xs font-semibold text-slate-700 hover:text-navy-900 bg-white border border-slate-200 rounded-xl shadow-xs hover:bg-slate-50 transition-colors inline-flex items-center space-x-1.5">
                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24-1.03-.32-2.12-.32-3.229 0-3.314 2.015-6 4.5-6s4.5 2.686 4.5 6c0 1.109-.08 2.199-.32 3.229M12 17.25v4.5m-3-4.5h6m-8.25-9h10.5" />
                </svg>
                <span>Cetak Lembar Laporan</span>
            </button>
            <a href="{{ route('home') }}" class="px-3.5 py-2 text-xs font-semibold text-slate-700 hover:text-navy-900 bg-white border border-slate-200 rounded-xl shadow-xs hover:bg-slate-50 transition-colors">
                ← Kembali
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Kolom Kiri: Detail Laporan Utama (8 Kolom) -->
        <div class="lg:col-span-8 space-y-6">
            
            <div class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-xs">
                
                <!-- Status & Tiket Header -->
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <span class="text-xs font-mono font-bold text-primary-700 bg-primary-50 px-3 py-1 rounded-lg">
                        NOMOR REGISTER: #{{ $report->ticket_number }}
                    </span>
                    <span class="inline-flex items-center space-x-1.5 text-xs font-semibold px-3 py-1 rounded-full border {{ $statusMeta['class'] }}">
                        <span class="w-2 h-2 rounded-full {{ $statusMeta['dot'] }}"></span>
                        <span>{{ $statusMeta['label'] }}</span>
                    </span>
                </div>

                <!-- Klasifikasi -->
                <div class="mb-3">
                    <span class="inline-flex items-center text-xs font-bold px-3 py-1 rounded-md border uppercase tracking-wider {{ $report->category ? $report->category->getBadgeClass() : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                        {{ $report->category->name ?? 'Umum' }}
                    </span>
                </div>

                <!-- Judul Utama -->
                <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight leading-snug">
                    {{ $report->title }}
                </h1>

                <!-- Meta Tanggal & Lokasi Singkat -->
                <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-slate-600">
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Diajukan: <strong>{{ $report->created_at->translatedFormat('d F Y, H:i') }} WIB</strong></span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                        </svg>
                        <span class="truncate">{{ $report->address }}</span>
                    </div>
                </div>

                <!-- Foto Bukti Kondisi Lapangan -->
                @if(!empty($report->image_url))
                    <div class="mt-6">
                        <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Dokumentasi Bukti Lapangan:</span>
                        <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                            <img src="{{ asset($report->image_url) }}" alt="Bukti Foto" class="w-full max-h-96 object-contain">
                        </div>
                    </div>
                @endif

                <!-- Uraian Kronologi Lengkap -->
                <div class="mt-6">
                    <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Uraian & Kronologi Permasalahan:</span>
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 leading-relaxed whitespace-pre-line">
                        {{ $report->description }}
                    </div>
                </div>

                <!-- Titik Lokasi Peta Interaktif -->
                @if(!empty($report->latitude) && !empty($report->longitude))
                    <div class="mt-6">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Peta Titik Koordinat Pengaduan:</span>
                            <span class="text-[11px] font-mono text-slate-500">Lat: {{ $report->latitude }}, Lng: {{ $report->longitude }}</span>
                        </div>
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <div id="detail-map" class="w-full h-56 bg-slate-100"></div>
                        </div>
                    </div>
                @endif

                <!-- Bagian Dukungan Warga (Upvote) -->
                <div class="mt-8 pt-6 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <span class="block text-xs font-bold text-navy-900 uppercase tracking-wider">Tingkat Urgensi Publik</span>
                        <span class="text-xs text-slate-500">Laporan didukung oleh <strong>{{ $report->upvotes_count }}</strong> warga sekitar</span>
                    </div>

                    <form method="POST" action="{{ route('reports.support', $report->ticket_number) }}">
                        @csrf
                        @auth
                            <button type="submit" class="inline-flex items-center space-x-2 text-xs font-bold px-4 py-2.5 rounded-xl border transition-all {{ $hasSupported ? 'bg-primary-600 text-white border-primary-700 shadow-xs' : 'bg-white text-navy-900 border-slate-300 hover:bg-slate-50' }}">
                                <svg class="w-4 h-4 {{ $hasSupported ? 'text-white' : 'text-slate-500' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                                </svg>
                                <span>{{ $hasSupported ? 'Batalkan Dukungan Saya' : 'Dukung Penanganan Laporan Ini' }}</span>
                            </button>
                        @else
                            <a href="{{ route('login', ['redirect' => url()->current()]) }}" class="inline-flex items-center space-x-2 text-xs font-bold px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition-colors">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                                </svg>
                                <span>Masuk untuk Mendukung Laporan</span>
                            </a>
                        @endauth
                    </form>
                </div>

            </div>

            <!-- Panel Tindak Lanjut Khusus Petugas / Administrator -->
            @if($isOfficerOrAdmin)
                <div class="bg-white border-2 border-primary-500/30 rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center space-x-2 mb-4">
                        <span class="w-2.5 h-2.5 rounded-full bg-primary-600 animate-pulse"></span>
                        <h3 class="text-sm font-bold text-navy-900 uppercase tracking-wider">Aksi Tindak Lanjut Petugas Lapangan</h3>
                    </div>

                    <form method="POST" action="{{ route('reports.updateStatus', $report->ticket_number) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Perbarui Status Penanganan <span class="text-rose-600">*</span>
                                </label>
                                <select name="status" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                                    <option value="pending" {{ $report->status === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                                    <option value="in_progress" {{ $report->status === 'in_progress' ? 'selected' : '' }}>Sedang Ditindaklanjuti</option>
                                    <option value="resolved" {{ $report->status === 'resolved' ? 'selected' : '' }}>Selesai Ditangani</option>
                                    <option value="rejected" {{ $report->status === 'rejected' ? 'selected' : '' }}>Laporan Ditolak</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Unggah Foto Hasil Tindak Lanjut (Opsional)
                                </label>
                                <input type="file" name="proof_image" accept="image/*" class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-primary-700 hover:file:bg-blue-100">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Catatan Resmi Petugas Penanggung Jawab <span class="text-rose-600">*</span>
                            </label>
                            <textarea name="notes" rows="3" required placeholder="Tuliskan tindakan teknis yang telah diambil atau alasan perubahan status laporan..."
                                      class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50"></textarea>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                                Simpan Pembaharuan Status Resmi
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- Ruang Klarifikasi Lapangan Terlindungi (Masked Two-Way Clarification) -->
            <div id="ruang-klarifikasi" class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 text-primary-700 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a.75.75 0 01-1.154-.63 4.5 4.5 0 01.993-2.656C4.195 16.326 3 14.28 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-navy-900 uppercase tracking-wider">Ruang Klarifikasi Lapangan Terlindungi</h3>
                            <p class="text-[11px] text-slate-500">Saluran tanya-jawab teknis antara pelapor dan petugas dinas tanpa mengekspos nomor kontak atau email pribadi.</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center space-x-1 text-[10px] bg-emerald-50 text-emerald-800 border border-emerald-200 px-2 py-0.5 rounded-full font-semibold self-start sm:self-auto">
                        <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Saluran Terproteksi (Masked)</span>
                    </span>
                </div>

                <!-- Daftar Pesan Klarifikasi -->
                @if($report->messages->isEmpty())
                    <div class="p-4 bg-slate-50 border border-dashed border-slate-200 rounded-xl text-center text-xs text-slate-500 space-y-1">
                        <p class="font-medium text-slate-700">Belum ada pertukaran pesan klarifikasi pada laporan ini.</p>
                        <p class="text-[11px]">Petugas lapangan dapat menanyakan patokan lokasi spesifik di sini, dan pelapor dapat membalas dengan aman.</p>
                    </div>
                @else
                    <div class="space-y-3 max-h-96 overflow-y-auto pr-1">
                        @foreach($report->messages as $msg)
                            @php
                                $isMsgAuthor = $msg->user_id === $report->user_id;
                                $isMe = Auth::check() && Auth::id() === $msg->user_id;
                            @endphp
                            <div class="p-3.5 rounded-xl border text-xs {{ $isMsgAuthor ? 'bg-blue-50/70 border-blue-200/80 ml-0 sm:mr-8' : 'bg-slate-50 border-slate-200 mr-0 sm:ml-8' }}">
                                <div class="flex items-center justify-between mb-1.5 gap-2">
                                    <div class="flex items-center space-x-1.5 flex-wrap">
                                        @if($isMsgAuthor)
                                            @if($report->is_anonymous)
                                                <span class="font-bold text-primary-800">
                                                    {{ $isMe ? 'Anda (Pelapor - Mode Anonim)' : 'Warga Pelapor (Identitas Terproteksi)' }}
                                                </span>
                                                <span class="text-[9px] bg-amber-100 text-amber-800 font-semibold px-1.5 py-0.2 rounded">Anonim</span>
                                            @else
                                                <span class="font-bold text-primary-800">
                                                    {{ $isMe ? 'Anda (' . $msg->user->name . ')' : $msg->user->name . ' (Pelapor)' }}
                                                </span>
                                            @endif
                                        @elseif($msg->user->isAdmin())
                                            <span class="font-bold text-indigo-900">Administrator: {{ $msg->user->name }}</span>
                                            <span class="text-[9px] bg-indigo-100 text-indigo-800 font-semibold px-1.5 py-0.2 rounded">Admin</span>
                                        @elseif($msg->user->isOfficer())
                                            <span class="font-bold text-blue-900">Petugas Lapangan: {{ $msg->user->name }}</span>
                                            <span class="text-[9px] bg-blue-100 text-blue-800 font-semibold px-1.5 py-0.2 rounded">Petugas DLH</span>
                                        @else
                                            <span class="font-bold text-slate-800">{{ $msg->user->name }}</span>
                                        @endif
                                    </div>
                                    <span class="text-[10px] text-slate-400 whitespace-nowrap">
                                        {{ $msg->created_at->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                </div>
                                <div class="text-slate-800 leading-relaxed whitespace-pre-line text-xs font-sans">
                                    {{ $msg->message }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Form Kirim Pesan Klarifikasi -->
                @auth
                    @php
                        $canChat = (Auth::id() === $report->user_id) || Auth::user()->isOfficer() || Auth::user()->isAdmin();
                    @endphp

                    @if($canChat)
                        <form method="POST" action="{{ route('reports.sendMessage', $report->ticket_number) }}" class="space-y-2 pt-2 border-t border-slate-100">
                            @csrf
                            <div>
                                <label for="chat-message" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Tulis Pesan Klarifikasi
                                    @if(Auth::id() === $report->user_id && $report->is_anonymous)
                                        <span class="text-[10px] text-emerald-600 font-normal lowercase">(identitas Anda tetap aman terlindungi)</span>
                                    @endif
                                </label>
                                <textarea id="chat-message" name="message" rows="2" required
                                          placeholder="{{ Auth::id() === $report->user_id ? 'Tuliskan detail patokan lokasi atau jawaban klarifikasi di sini...' : 'Tuliskan pertanyaan klarifikasi teknis kepada pelapor...' }}"
                                          class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50 transition-all"></textarea>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] text-slate-400 flex items-center space-x-1">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                                    <span>Saluran privat khusus pengaduan ini.</span>
                                </span>
                                <button type="submit" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors inline-flex items-center space-x-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
                                    <span>Kirim Pesan Terlindungi</span>
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-500">
                            🔒 <em>Saluran klarifikasi ini bersifat rahasia dan dibatasi khusus untuk pelapor terdaftar dan petugas berwenang.</em>
                        </div>
                    @endif
                @else
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600 flex items-center justify-between">
                        <span>Ingin ikut serta dalam klarifikasi ini?</span>
                        <a href="{{ route('login', ['redirect' => route('reports.show', $report->ticket_number)]) }}" class="font-bold text-primary-600 hover:underline">
                            Masuk ke Akun
                        </a>
                    </div>
                @endauth
            </div>

        </div>

        <!-- Kolom Kanan: Garis Waktu & Info Pelapor (4 Kolom) -->
        <div class="lg:col-span-4 space-y-6">
            
            <!-- Box Informasi Pelapor -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs">
                <h3 class="text-xs font-bold text-navy-900 uppercase tracking-wider mb-3">Informasi Pelapor</h3>
                <div class="space-y-2 text-xs">
                    <div>
                        <span class="block text-slate-400 text-[11px]">Nama Pelapor:</span>
                        <span class="font-bold text-navy-900">{{ $reporterDisplay }}</span>
                    </div>

                    @if($report->is_anonymous)
                        <div class="p-2.5 bg-amber-50 border border-amber-200 rounded-xl text-[11px] text-amber-900 flex items-start space-x-2">
                            <svg class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            <div>
                                <span class="font-bold">Mode Perlindungan Pelapor Aktif</span>
                                <p class="text-amber-800 text-[10px] mt-0.5">Identitas pelapor disamarkan dari publik dan petugas lapangan guna mencegah intimidasi.</p>
                            </div>
                        </div>
                    @endif

                    @auth
                        @if($report->is_anonymous)
                            @if(Auth::user()->isAdmin())
                                @if($report->isUnmasked())
                                    <!-- Super Admin Audit Log - SUDAH DIBUKA SECARA SAH -->
                                    <div id="audit-identitas" class="mt-3 pt-3 border-t border-emerald-300 bg-emerald-50/80 p-3.5 rounded-xl text-[11px] text-emerald-950">
                                        <div class="flex items-center justify-between font-bold text-emerald-900 uppercase tracking-wider mb-2">
                                            <span>Audit Otoritas Super Admin:</span>
                                            <span class="text-[9px] bg-emerald-200 text-emerald-900 px-1.5 py-0.5 rounded font-mono font-bold">UNMASKED / AUDIT RESMI</span>
                                        </div>
                                        <div class="space-y-1 bg-white/80 p-2.5 rounded-lg border border-emerald-200/80 mb-2">
                                            <div class="text-slate-800">Nama Asli: <strong>{{ $report->user->name }}</strong></div>
                                            <div class="text-slate-800">Email: <span class="font-mono">{{ $report->user->email }}</span></div>
                                            <div class="text-slate-800">Telepon: <span class="font-mono">{{ $report->user->phone ?? '-' }}</span></div>
                                        </div>
                                        @if($log = $report->latestUnmaskLog)
                                            <div class="border-t border-emerald-200 pt-2 text-[10px] text-emerald-800 space-y-0.5">
                                                <div><strong class="text-emerald-950">Alasan Kebutuhan Audit:</strong> "{{ $log->reason }}"</div>
                                                <div>Dibuka oleh: <strong>{{ $log->admin->name }}</strong> ({{ $log->created_at->translatedFormat('d M Y, H:i') }} WIB)</div>
                                                <div class="font-mono text-[9px] text-emerald-700">Audit Trail: #SEC-LOG-{{ $log->id }} | IP: {{ $log->ip_address }}</div>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <!-- Super Admin Audit Log - Identitas Belum Dibuka -->
                                    <div id="audit-identitas" class="mt-3 pt-3 border-t border-indigo-200 bg-indigo-50/70 p-3.5 rounded-xl text-[11px] text-indigo-950">
                                        <div class="flex items-center justify-between font-bold text-indigo-900 uppercase tracking-wider mb-2">
                                            <span>Audit Otoritas Super Admin:</span>
                                            <span class="text-[9px] bg-indigo-200 text-indigo-800 px-1 py-0.2 rounded font-mono font-bold">CONFIDENTIAL</span>
                                        </div>
                                        <div class="space-y-1 bg-white/70 p-2.5 rounded-lg border border-indigo-200/60 mb-2 text-slate-700">
                                            <div>Nama: <strong class="font-mono text-slate-800">{{ $report->getMaskedName() }}</strong> <span class="text-[10px] text-indigo-700 font-semibold">[Disamarkan]</span></div>
                                            <div>Email: <span class="font-mono text-slate-500">{{ $report->getMaskedEmail() }}</span></div>
                                            <div>Telepon: <span class="font-mono text-slate-500">{{ $report->getMaskedPhone() }}</span></div>
                                        </div>
                                        <p class="text-[10px] text-indigo-900 mb-2 leading-relaxed">
                                            🔒 Identitas pelapor disamarkan. Pembukaan data hanya diizinkan untuk keperluan investigasi resmi dengan alasan tertulis.
                                        </p>
                                        
                                        <details class="group bg-white rounded-lg border border-indigo-200 overflow-hidden">
                                            <summary class="px-3 py-2 cursor-pointer font-bold text-xs text-indigo-700 hover:bg-indigo-50 transition-colors flex items-center justify-between select-none">
                                                <span class="flex items-center space-x-1.5">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                                                    <span>Buka Identitas (Justification Form)</span>
                                                </span>
                                                <span class="text-[10px] text-slate-400 group-open:rotate-180 transition-transform">▼</span>
                                            </summary>
                                            <form method="POST" action="{{ route('reports.unmask', $report->ticket_number) }}" class="p-3 bg-slate-50 border-t border-indigo-100 space-y-2.5">
                                                @csrf
                                                <div>
                                                    <label for="reason" class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                                        Alasan Kebutuhan Audit Resmi <span class="text-rose-600">*</span>
                                                    </label>
                                                    <textarea id="reason" name="reason" rows="2" required placeholder="Contoh: Investigasi tindak lanjut aduan dugaan fiktif / audit penegakan hukum lingkungan..."
                                                              class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-indigo-500 bg-white"></textarea>
                                                </div>
                                                <div class="flex items-start space-x-2">
                                                    <input type="checkbox" id="confirmation" name="confirmation" value="1" required class="mt-0.5 h-3.5 w-3.5 text-indigo-600 rounded border-slate-300">
                                                    <label for="confirmation" class="text-[10px] text-slate-600 leading-tight">
                                                        Saya menyatakan bahwa akses pembukaan identitas ini dilakukan demi akuntabilitas hukum dan dicatat dalam audit trail.
                                                    </label>
                                                </div>
                                                <button type="submit" class="w-full py-2 bg-indigo-700 hover:bg-indigo-800 text-white font-bold text-xs rounded-lg shadow-xs transition-colors flex items-center justify-center space-x-1.5">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    <span>Konfirmasi & Catat Audit Pembukaan</span>
                                                </button>
                                            </form>
                                        </details>
                                    </div>
                                @endif
                            @elseif(Auth::user()->isOfficer())
                                <!-- Petugas Lapangan Dilarang Membuka Identitas Pelapor Anonim -->
                                <div class="mt-3 pt-3 border-t border-slate-200 bg-slate-100/80 p-3 rounded-xl text-[11px] text-slate-600">
                                    <div class="flex items-center space-x-1.5 font-bold text-slate-700 mb-1">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2.25 2.25 0 002.25-2.25v-6a2.25 2.25 0 00-2.25-2.25H6a2.25 2.25 0 00-2.25 2.25v6A2.25 2.25 0 006 21zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                        <span>Kerahasiaan Pelapor Terproteksi</span>
                                    </div>
                                    <p class="text-[10px] text-slate-500">Petugas lapangan tidak memiliki wewenang untuk melihat data identitas pelapor anonim.</p>
                                </div>
                            @endif
                        @else
                            @if(Auth::user()->isOfficer() || Auth::user()->isAdmin())
                                <!-- Laporan Terbuka (Pelapor Tidak Memilih Opsi Anonim) -->
                                <div class="mt-3 pt-3 border-t border-slate-200 bg-blue-50/60 p-3 rounded-xl text-[11px]">
                                    <span class="block font-bold text-primary-700 mb-1 uppercase tracking-wider">Kontak Koordinasi Lapangan:</span>
                                    <div class="text-slate-700">Nama Asli: <strong>{{ $report->user->name }}</strong></div>
                                    <div class="text-slate-700">Email: {{ $report->user->email }}</div>
                                    <div class="text-slate-700">Telepon: {{ $report->user->phone ?? '-' }}</div>
                                </div>
                            @endif
                        @endif
                    @endauth
                </div>
            </div>

            <!-- Garis Waktu Penanganan (Audit Timeline) -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs">
                <h3 class="text-xs font-bold text-navy-900 uppercase tracking-wider mb-4">Garis Waktu Penanganan Resmi</h3>
                
                @if($report->timelines->isEmpty())
                    <p class="text-xs text-slate-500">Belum ada riwayat catatan tindak lanjut.</p>
                @else
                    <div class="relative border-l-2 border-primary-200 ml-3 space-y-6">
                        @foreach($report->timelines as $step)
                            @php $sMeta = $step->getStatusMeta(); @endphp
                            <div class="relative pl-6">
                                <!-- Marker Dot -->
                                <span class="absolute -left-[9px] top-1 w-4 h-4 rounded-full border-2 border-white bg-primary-600"></span>

                                <!-- Waktu & Status Badge -->
                                <div class="flex items-center space-x-2 mb-1">
                                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md border {{ $sMeta['class'] }}">
                                        {{ $sMeta['label'] }}
                                    </span>
                                </div>

                                <div class="text-[11px] text-slate-400 mb-1.5">
                                    {{ $step->created_at->translatedFormat('d F Y, H:i') }} WIB
                                </div>

                                <!-- Catatan Petugas -->
                                <p class="text-xs text-slate-700 bg-slate-50 p-2.5 rounded-xl border border-slate-200 leading-relaxed">
                                    {{ $step->notes }}
                                </p>

                                <!-- Bukti Selesai Foto jika ada -->
                                @if(!empty($step->proof_image))
                                    <div class="mt-2 rounded-xl border border-slate-200 overflow-hidden">
                                        <span class="block text-[10px] font-bold text-emerald-800 bg-emerald-50 px-2 py-1 border-b border-emerald-100">
                                            Dokumentasi Hasil Penanganan:
                                        </span>
                                        <img src="{{ asset($step->proof_image) }}" alt="Bukti Hasil Penanganan" class="w-full max-h-40 object-cover">
                                    </div>
                                @endif

                                @if($step->status === 'pending')
                                    <div class="mt-1 text-[10px] text-slate-500">
                                        Verifikasi Awal: <strong class="text-navy-900">Sistem Antrean Otomatis</strong>
                                    </div>
                                @else
                                    <div class="mt-1 text-[10px] text-slate-500">
                                        Petugas Penanggung Jawab: <strong class="text-navy-900">{{ $step->officer->name ?? 'Petugas Lapangan' }}</strong>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

    </div>

</div>
@endsection

@push('scripts')
@if(!empty($report->latitude) && !empty($report->longitude))
<script>
document.addEventListener('DOMContentLoaded', function() {
    const lat = {{ $report->latitude }};
    const lng = {{ $report->longitude }};

    const detailMap = L.map('detail-map', {
        scrollWheelZoom: false
    }).setView([lat, lng], 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap kontributor'
    }).addTo(detailMap);

    const marker = L.marker([lat, lng]).addTo(detailMap);
    marker.bindPopup(`<strong>Lokasi Pengaduan:</strong><br>{{ addslashes($report->address) }}`).openPopup();
});
</script>
@endif
@endpush
