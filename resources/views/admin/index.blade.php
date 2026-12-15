@extends('layouts.app')

@section('title', 'Panel Administrator - Tata Kelola Sistem')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Top Header Admin -->
    <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
            <div class="flex items-center space-x-2 text-xs font-bold text-navy-900 uppercase tracking-wider mb-1">
                <span>Pusat Kendali Sistem</span>
                <span>•</span>
                <span>Manajemen Pengguna & Tata Kelola</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">Panel Pengaturan Pengguna & Master Sistem</h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Kelola hak akses pengguna, pendaftaran akun petugas pelaksana, serta master data kategori pengaduan lingkungan.
            </p>
        </div>

        <div class="flex items-center space-x-2">
            <span class="inline-flex items-center px-3.5 py-1.5 rounded-xl bg-navy-900 text-white text-xs font-bold shadow-xs">
                Otoritas: Administrator Sistem
            </span>
        </div>
    </div>

    <!-- Tab Navigasi Admin -->
    <div class="flex flex-wrap items-center gap-2 mb-8 border-b border-slate-200 pb-3 text-xs font-bold">
        <a href="{{ route('admin.index', ['tab' => 'users']) }}" 
           class="px-4 py-2.5 rounded-xl transition-all inline-flex items-center space-x-2 {{ $tab === 'users' ? 'bg-primary-600 text-white shadow-md shadow-primary-500/20' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
            </svg>
            <span>Manajemen Pengguna & Petugas ({{ (int)$overview['total_users'] }})</span>
        </a>

        <a href="{{ route('admin.index', ['tab' => 'categories']) }}" 
           class="px-4 py-2.5 rounded-xl transition-all inline-flex items-center space-x-2 {{ $tab === 'categories' ? 'bg-primary-600 text-white shadow-md shadow-primary-500/20' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
            </svg>
            <span>Master Kategori Masalah</span>
        </a>

        <a href="{{ route('admin.index', ['tab' => 'reports']) }}" 
           class="px-4 py-2.5 rounded-xl transition-all inline-flex items-center space-x-2 {{ $tab === 'reports' ? 'bg-primary-600 text-white shadow-md shadow-primary-500/20' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
            </svg>
            <span>Audit Seluruh Laporan</span>
        </a>

        <a href="{{ route('admin.index', ['tab' => 'overview']) }}" 
           class="px-4 py-2.5 rounded-xl transition-all inline-flex items-center space-x-2 {{ $tab === 'overview' ? 'bg-primary-600 text-white shadow-md shadow-primary-500/20' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
            </svg>
            <span>Ringkasan Statistik</span>
        </a>

        <a href="{{ route('admin.index', ['tab' => 'audit_logs']) }}" 
           class="px-4 py-2.5 rounded-xl transition-all inline-flex items-center space-x-2 {{ $tab === 'audit_logs' ? 'bg-indigo-700 text-white shadow-md shadow-indigo-600/20' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2.25 2.25 0 002.25-2.25v-6a2.25 2.25 0 00-2.25-2.25H6a2.25 2.25 0 00-2.25 2.25v6A2.25 2.25 0 006 21zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
            <span>Log Audit Identitas ({{ (int)$overview['total_unmask_audits'] }})</span>
        </a>

        <a href="{{ route('admin.index', ['tab' => 'security']) }}" 
           class="px-4 py-2.5 rounded-xl transition-all inline-flex items-center space-x-2 {{ $tab === 'security' ? 'bg-rose-700 text-white shadow-md shadow-rose-600/20' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-7.5-6H19.5A2.25 2.25 0 0121.75 6v12A2.25 2.25 0 0119.5 20.25H4.5A2.25 2.25 0 012.25 18V6A2.25 2.25 0 014.5 3.75h7.5z" />
            </svg>
            <span>Keamanan & Log Aktivitas ({{ (int)$overview['total_activity_logs'] }})</span>
        </a>
    </div>

    <!-- TAB 1: MANAJEMEN PENGGUNA & PETUGAS -->
    @if($tab === 'users')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            
            <!-- Daftar Pengguna (8 Kolom) -->
            <div class="lg:col-span-8 space-y-6">
                
                <!-- Filter Toolbar User -->
                <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-xs">
                    <form method="GET" action="{{ route('admin.index') }}" class="flex flex-col sm:flex-row gap-3 text-xs">
                        <input type="hidden" name="tab" value="users">
                        
                        <div class="flex-grow">
                            <input type="text" name="uq" value="{{ request('uq') }}" placeholder="Cari nama, email persis, atau telepon persis..." 
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                        </div>

                        <select name="role" class="px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                            <option value="">Semua Peran</option>
                            <option value="citizen" {{ request('role') === 'citizen' ? 'selected' : '' }}>Warga Pelapor</option>
                            <option value="officer" {{ request('role') === 'officer' ? 'selected' : '' }}>Petugas Lapangan</option>
                            <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Administrator</option>
                        </select>

                        <button type="submit" class="px-4 py-2 bg-navy-900 hover:bg-navy-950 text-white font-bold rounded-lg transition-colors">
                            Filter
                        </button>
                    </form>
                </div>

                <!-- Tabel Pengguna -->
                <div class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
                    <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-navy-900 uppercase tracking-wider">Daftar Akun Terdaftar ({{ $allUsers->count() }})</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 text-slate-600 uppercase tracking-wider font-semibold border-b border-slate-200">
                                <tr>
                                    <th class="py-3 px-4">Nama & Email</th>
                                    <th class="py-3 px-4">Telepon</th>
                                    <th class="py-3 px-4">Peran (Role)</th>
                                    <th class="py-3 px-4">Laporan</th>
                                    <th class="py-3 px-4 text-right">Kelola Akses</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 text-slate-700">
                                @foreach($allUsers as $u)
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="py-3.5 px-4">
                                            <div class="font-bold text-navy-900">{{ $u->name }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $u->email }}</div>
                                        </td>
                                        <td class="py-3.5 px-4 font-mono text-slate-600">
                                            {{ $u->phone ?? '-' }}
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            @if($u->role === 'admin')
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-navy-900 text-white uppercase tracking-wider">
                                                    Admin
                                                </span>
                                            @elseif($u->role === 'officer')
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-primary-800 border border-blue-200 uppercase tracking-wider">
                                                    Petugas
                                                </span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 uppercase tracking-wider">
                                                    Warga
                                                </span>
                                            @endif
                                            <div class="mt-1">
                                                @if($u->hasAcceptedCurrentTerms())
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        T&C v{{ $u->terms_version }} ✓
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                        Belum Setuju T&C
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 font-bold text-navy-900">
                                            {{ $u->reports_count }}
                                        </td>
                                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                            @if($u->id !== Auth::id())
                                                <!-- Form Ubah Role Cepat -->
                                                <form method="POST" action="{{ route('admin.changeRole', $u->id) }}" class="inline-flex items-center space-x-1">
                                                    @csrf
                                                    <select name="new_role" onchange="this.form.submit()" class="text-[11px] font-medium py-1 px-2 border border-slate-300 rounded-lg bg-white">
                                                        <option value="citizen" {{ $u->role === 'citizen' ? 'selected' : '' }}>Ubah: Warga</option>
                                                        <option value="officer" {{ $u->role === 'officer' ? 'selected' : '' }}>Ubah: Petugas</option>
                                                        <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Ubah: Admin</option>
                                                    </select>
                                                </form>

                                                <!-- Tombol Hapus -->
                                                <form method="POST" action="{{ route('admin.deleteUser', $u->id) }}" class="inline-block ml-1" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun ini?')">
                                                    @csrf
                                                    <button type="submit" class="p-1 text-slate-400 hover:text-rose-600 transition-colors" title="Hapus Akun">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-[10px] text-slate-400 italic">Akun Anda Sendiri</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- Form Tambah Petugas Baru (4 Kolom) -->
            <div class="lg:col-span-4">
                <div class="bg-white border-2 border-primary-500/30 rounded-2xl p-6 shadow-sm sticky top-28">
                    
                    <div class="flex items-center space-x-2 mb-4 pb-3 border-b border-slate-100">
                        <div class="w-8 h-8 rounded-lg bg-primary-100 text-primary-700 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.375 12.375 0 014 19.235z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-navy-900 uppercase tracking-wider">Tambah Petugas Baru</h3>
                            <span class="text-[11px] text-slate-500">Mendaftarkan personel eksekusi lapangan</span>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.addOfficer') }}" class="space-y-4 text-xs">
                        @csrf

                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Petugas Resmi</label>
                            <input type="text" name="name" required placeholder="Contoh: Hendra Wijaya S.T." 
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Alamat Email Dinas/Kerja</label>
                            <input type="email" name="email" required placeholder="petugas2@lapor.go.id" 
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Nomor Telepon Operasional</label>
                            <input type="text" name="phone" required placeholder="081299887766" 
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Kata Sandi Awal</label>
                            <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter" 
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                        </div>

                        <div class="p-3 bg-blue-50/80 border border-blue-100 rounded-xl text-[11px] text-primary-900">
                            Akun ini akan langsung memiliki akses ke <strong>Ruang Kerja & Eksekusi Petugas</strong> untuk menangani laporan warga.
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-xl shadow-xs transition-colors">
                            + Daftarkan Petugas Lapangan
                        </button>
                    </form>

                </div>
            </div>

        </div>

    <!-- TAB 2: MANAJEMEN MASTER KATEGORI -->
    @elseif($tab === 'categories')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            
            <div class="lg:col-span-8">
                <div class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
                    <div class="p-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="text-xs font-bold text-navy-900 uppercase tracking-wider">Daftar Klasifikasi Masalah Lingkungan</h3>
                    </div>

                    <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-600 uppercase tracking-wider font-semibold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Nama Klasifikasi</th>
                                <th class="py-3 px-4">Ruang Lingkup Deskripsi</th>
                                <th class="py-3 px-4">Jumlah Laporan</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 text-slate-700">
                            @foreach($allCategories as $c)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="py-3.5 px-4 font-bold text-navy-900 whitespace-nowrap">
                                        {{ $c->name }}
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-500">
                                        {{ $c->description ?: '-' }}
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-primary-700">
                                        {{ $c->reports_count }} berkas
                                    </td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        @if($c->reports_count === 0)
                                            <form method="POST" action="{{ route('admin.deleteCategory', $c->id) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                                @csrf
                                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                            </form>
                                        @else
                                            <span class="text-[10px] text-slate-400">Aktif Digunakan</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>

            <!-- Form Tambah Kategori -->
            <div class="lg:col-span-4">
                <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                    <h3 class="text-sm font-bold text-navy-900 uppercase tracking-wider mb-2">Tambah Kategori Baru</h3>
                    <p class="text-xs text-slate-500 mb-4">Tambahkan opsi bidang masalah lingkungan baru ke dalam formulir pelaporan warga.</p>

                    <form method="POST" action="{{ route('admin.addCategory') }}" class="space-y-4 text-xs">
                        @csrf

                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Kategori</label>
                            <input type="text" name="name" required placeholder="Contoh: Kebocoran Pipa Air Bersih"
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Deskripsi Ruang Lingkup</label>
                            <textarea name="description" rows="3" placeholder="Penjelasan singkat ruang lingkup permasalahan..."
                                      class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/20 bg-slate-50"></textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-navy-900 hover:bg-navy-950 text-white font-bold rounded-xl transition-colors">
                            + Tambahkan Kategori
                        </button>
                    </form>
                </div>
            </div>

        </div>

    <!-- TAB 3: AUDIT SELURUH LAPORAN -->
    @elseif($tab === 'reports')
        <div class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
            
            <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                <span class="font-bold text-navy-900 uppercase tracking-wider">Log Audit Pengaduan Masuk ({{ $allReports->count() }})</span>
                
                <form method="GET" action="{{ route('admin.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto">
                    <input type="hidden" name="tab" value="reports">
                    <input type="text" name="rq" value="{{ request('rq') }}" placeholder="Cari nomor tiket, judul, pelapor..."
                           class="w-full sm:w-64 px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none bg-white text-xs">
                    <button type="submit" class="px-3 py-2 sm:py-1.5 bg-navy-900 text-white font-bold rounded-lg text-xs">Cari</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase tracking-wider font-semibold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Nomor Tiket</th>
                            <th class="py-3 px-4">Pelapor (Asli)</th>
                            <th class="py-3 px-4">Judul & Kategori</th>
                            <th class="py-3 px-4">Tanggal Masuk</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-slate-700">
                        @foreach($allReports as $rep)
                            @php $meta = $rep->getStatusMeta(); @endphp
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-3.5 px-4 font-mono font-bold text-navy-900">
                                    #{{ $rep->ticket_number }}
                                    @if($rep->is_anonymous)
                                        <span class="block text-[10px] text-amber-700 font-semibold">🛡️ [Anonim Terproteksi]</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-navy-900">{{ $rep->user->name }}</div>
                                    <div class="text-[11px] text-slate-500 font-mono">{{ $rep->user->phone ?? '-' }}</div>
                                    @if($rep->is_anonymous)
                                        <span class="text-[10px] text-amber-800 bg-amber-100 px-1.5 py-0.5 rounded font-medium">Disamarkan dari Petugas Lapangan</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 max-w-xs">
                                    <span class="inline-flex items-center text-[10px] font-bold px-2 py-0.5 rounded border uppercase tracking-wider {{ $rep->category ? $rep->category->getBadgeClass() : 'bg-slate-100 text-slate-700 border-slate-200' }}">{{ $rep->category->name ?? 'Umum' }}</span>
                                    <span class="font-semibold text-navy-900 line-clamp-1">{{ $rep->title }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500 whitespace-nowrap">
                                    {{ $rep->created_at->translatedFormat('d F Y, H:i') }} WIB
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full border text-[11px] font-semibold {{ $meta['class'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $meta['dot'] }}"></span>
                                        <span>{{ $meta['label'] }}</span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <a href="{{ route('reports.show', $rep->ticket_number) }}" class="font-bold text-primary-600 hover:underline">
                                        Buka Tiket &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        </div>

    <!-- TAB 4: RINGKASAN STATISTIK -->
    @elseif($tab === 'overview')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="p-5 bg-white border border-slate-200 rounded-2xl shadow-xs">
                <span class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Total Pengguna</span>
                <span class="mt-2 block text-3xl font-extrabold text-navy-900">{{ (int)$overview['total_users'] }}</span>
                <span class="text-xs text-slate-400">Termasuk warga & petugas</span>
            </div>

            <div class="p-5 bg-white border border-slate-200 rounded-2xl shadow-xs">
                <span class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Warga Terdaftar</span>
                <span class="mt-2 block text-3xl font-extrabold text-slate-700">{{ (int)$overview['total_citizens'] }}</span>
                <span class="text-xs text-slate-400">Masyarakat / Pelapor</span>
            </div>

            <div class="p-5 bg-white border border-slate-200 rounded-2xl shadow-xs">
                <span class="block text-xs font-bold text-primary-600 uppercase tracking-wider">Petugas Lapangan</span>
                <span class="mt-2 block text-3xl font-extrabold text-primary-700">{{ (int)$overview['total_officers'] }}</span>
                <span class="text-xs text-slate-400">Petugas Pelaksana Lapangan</span>
            </div>

            <div class="p-5 bg-white border border-slate-200 rounded-2xl shadow-xs">
                <span class="block text-xs font-bold text-emerald-600 uppercase tracking-wider">Laporan Diselesaikan</span>
                <span class="mt-2 block text-3xl font-extrabold text-emerald-700">{{ (int)$overview['total_resolved'] }}</span>
                <span class="text-xs text-slate-400">Dari {{ (int)$overview['total_reports'] }} total pengaduan</span>
            </div>
        </div>

        <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs">
            <h3 class="text-sm font-bold text-navy-900 uppercase tracking-wider mb-2">Metrik Akuntabilitas & Integritas Sistem</h3>
            <p class="text-xs text-slate-600 leading-relaxed mb-4">
                Sistem Pengaduan Lingkungan Terpadu menggunakan Role-Based Access Control (RBAC) 3 lapis untuk menjamin netralitas, validitas laporan lapangan, dan kecepatan respons penanganan fasilitas umum.
            </p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl">
                    <span class="font-bold text-navy-900 block mb-1">Masyarakat / Citizen</span>
                    <span class="text-slate-500">Mempunyai hak pelaporan berbasis GPS & foto, pemantauan status tiket berkala, serta perlindungan kerahasiaan identitas via enkripsi audit.</span>
                </div>
                <div class="p-4 bg-blue-50 border border-blue-200 rounded-xl">
                    <span class="font-bold text-primary-800 block mb-1">Petugas / Field Officer</span>
                    <span class="text-slate-600">Menerima antrean kerja teknis, memiliki akses kontak darurat pelapor, serta bertanggung jawab mengunggah dokumentasi bukti fisik penyelesaian.</span>
                </div>
                <div class="p-4 bg-navy-900 text-white rounded-xl">
                    <span class="font-bold text-slate-100 block mb-1">Administrator Sistem</span>
                    <span class="text-slate-300">Menjaga kelangsungan master klasifikasi pengaduan, pendaftaran petugas operasional, serta audit log menyeluruh penanganan perkara.</span>
                </div>
            </div>
        </div>

    <!-- TAB 5: LOG AUDIT PEMBUKAAN IDENTITAS (SECURITY AUDIT TRAIL) -->
    @elseif($tab === 'audit_logs')
        <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50/50">
                <div>
                    <h3 class="text-sm font-bold text-navy-900 uppercase tracking-wider flex items-center space-x-2">
                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-7.5-6H19.5A2.25 2.25 0 0121.75 6v12a2.25 2.25 0 01-2.25 2.25H4.5A2.25 2.25 0 012.25 18V6A2.25 2.25 0 014.5 3.75z"/></svg>
                        <span>Security Audit Trail : Catatan Pembukaan Identitas Anonim</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Setiap pembukaan identitas pelapor anonim oleh Administrator dicatat permanen untuk akuntabilitas dan kepatuhan hukum.
                    </p>
                </div>
                <span class="text-xs font-mono font-bold bg-indigo-100 text-indigo-800 px-3 py-1 rounded-full border border-indigo-200">
                    {{ $allAuditLogs->count() }} Insiden Audit Tercatat
                </span>
            </div>

            @if($allAuditLogs->isEmpty())
                <div class="p-12 text-center text-xs text-slate-500 space-y-2">
                    <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto mb-2">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-7.5-6H19.5A2.25 2.25 0 0121.75 6v12a2.25 2.25 0 01-2.25 2.25H4.5A2.25 2.25 0 012.25 18V6A2.25 2.25 0 014.5 3.75z"/></svg>
                    </div>
                    <p class="font-bold text-slate-700 text-sm">Belum Ada Pembukaan Identitas Pelapor Anonim</p>
                    <p class="max-w-md mx-auto text-slate-500 text-[11px]">Seluruh laporan bertanda anonim saat ini dalam proteksi penuh. Tidak ada staf yang membuka data rahasia pelapor.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-3.5 px-4">Waktu & Ref Log</th>
                                <th class="py-3.5 px-4">Admin Pelaksana</th>
                                <th class="py-3.5 px-4">Tiket Pengaduan</th>
                                <th class="py-3.5 px-4">Identitas yang Dibuka</th>
                                <th class="py-3.5 px-4">Alasan Kebutuhan Audit</th>
                                <th class="py-3.5 px-4">Alamat IP & Jaringan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 text-slate-700 font-sans">
                            @foreach($allAuditLogs as $log)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <div class="font-mono font-bold text-indigo-900">#SEC-LOG-{{ $log->id }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $log->created_at->translatedFormat('d M Y, H:i') }} WIB</div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <div class="font-bold text-navy-900">{{ $log->admin->name ?? 'Admin Sistem' }}</div>
                                        <div class="text-[10px] text-slate-500 font-mono">{{ $log->admin->email ?? '-' }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 max-w-xs">
                                        @if($log->report)
                                            <a href="{{ route('reports.show', $log->report->ticket_number) }}" class="font-mono font-bold text-primary-700 hover:underline block">
                                                #{{ $log->report->ticket_number }}
                                            </a>
                                            <span class="text-[11px] text-slate-600 line-clamp-1">{{ $log->report->title }}</span>
                                        @else
                                            <span class="text-slate-400">[Laporan Terhapus]</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if($log->report && $log->report->user)
                                            <div class="font-bold text-slate-900">{{ $log->report->user->name }}</div>
                                            <div class="text-[11px] text-slate-500 font-mono">{{ $log->report->user->phone ?? '-' }}</div>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 max-w-xs">
                                        <div class="bg-indigo-50/70 border border-indigo-100 p-2 rounded-lg text-[11px] text-indigo-950 leading-relaxed font-sans italic">
                                            "{{ $log->reason }}"
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200">{{ $log->ip_address }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    <!-- TAB 6: KEAMANAN & LOG AKTIVITAS -->
    @elseif($tab === 'security')
        @php
            $summary = array_merge([
                'login_success'   => 0,
                'login_failed'    => 0,
                'login_locked'    => 0,
                'session_ended'   => 0,
                'unmasked'        => 0,
                'active_sessions' => 0,
            ], $securitySummary ?? []);
        @endphp

        <div class="space-y-6">
            <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs">
                    <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Login Berhasil</span>
                    <span class="mt-2 block text-2xl font-extrabold text-emerald-700">{{ (int) $summary['login_success'] }}</span>
                    <span class="text-[10px] text-slate-400">24 jam terakhir</span>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs">
                    <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Login Gagal</span>
                    <span class="mt-2 block text-2xl font-extrabold text-amber-700">{{ (int) $summary['login_failed'] }}</span>
                    <span class="text-[10px] text-slate-400">24 jam terakhir</span>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs">
                    <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Login Dikunci</span>
                    <span class="mt-2 block text-2xl font-extrabold text-rose-700">{{ (int) $summary['login_locked'] }}</span>
                    <span class="text-[10px] text-slate-400">24 jam terakhir</span>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs">
                    <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Sesi Berakhir</span>
                    <span class="mt-2 block text-2xl font-extrabold text-indigo-700">{{ (int) $summary['session_ended'] }}</span>
                    <span class="text-[10px] text-slate-400">24 jam terakhir</span>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs">
                    <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Identitas Dibuka</span>
                    <span class="mt-2 block text-2xl font-extrabold text-rose-700">{{ (int) $summary['unmasked'] }}</span>
                    <span class="text-[10px] text-slate-400">24 jam terakhir</span>
                </div>
                <div class="bg-navy-900 border border-navy-800 rounded-2xl p-4 shadow-xs">
                    <span class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider">Sesi Aktif</span>
                    <span class="mt-2 block text-2xl font-extrabold text-white">{{ (int) $summary['active_sessions'] }}</span>
                    <span class="text-[10px] text-slate-400">Akun dengan sesi aktif</span>
                </div>
            </div>

            <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50/50">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-navy-900 uppercase tracking-wider flex items-center space-x-2">
                                <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-7.5-6H19.5A2.25 2.25 0 0121.75 6v12A2.25 2.25 0 0119.5 20.25H4.5A2.25 2.25 0 012.25 18V6A2.25 2.25 0 014.5 3.75h7.5z" />
                                </svg>
                                <span>Keamanan & Log Aktivitas</span>
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Log peristiwa autentikasi, sesi, 2FA, persetujuan S&K, dan pembukaan identitas. Retensi otomatis 30 hari.
                            </p>
                        </div>
                        <span class="text-xs font-mono font-bold bg-rose-100 text-rose-800 px-3 py-1 rounded-full border border-rose-200">
                            {{ $securityLogs->total() }} Entri
                        </span>
                    </div>

                    <form method="GET" action="{{ route('admin.index') }}" class="grid grid-cols-1 md:grid-cols-6 gap-2 mt-4 text-xs">
                        <input type="hidden" name="tab" value="security">

                        <select name="event" class="px-3 py-2 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-rose-500/20">
                            <option value="">Semua Event</option>
                            @foreach(\App\Models\ActivityLog::EVENT_LABELS as $eventValue => $eventLabel)
                                <option value="{{ $eventValue }}" {{ request('event') === $eventValue ? 'selected' : '' }}>{{ $eventLabel }}</option>
                            @endforeach
                        </select>

                        <select name="severity" class="px-3 py-2 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-rose-500/20">
                            <option value="">Semua Severity</option>
                            <option value="info" {{ request('severity') === 'info' ? 'selected' : '' }}>Informasi</option>
                            <option value="warning" {{ request('severity') === 'warning' ? 'selected' : '' }}>Peringatan</option>
                            <option value="critical" {{ request('severity') === 'critical' ? 'selected' : '' }}>Kritis</option>
                        </select>

                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, deskripsi, email, IP..."
                               class="md:col-span-2 px-3 py-2 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-rose-500/20">

                        <input type="date" name="from" value="{{ request('from') }}" title="Dari tanggal"
                               class="px-3 py-2 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-rose-500/20">

                        <div class="flex gap-2">
                            <input type="date" name="to" value="{{ request('to') }}" title="Sampai tanggal"
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-rose-500/20">
                            <button type="submit" class="px-4 py-2 bg-rose-700 hover:bg-rose-800 text-white font-bold rounded-lg transition-colors whitespace-nowrap">
                                Filter
                            </button>
                        </div>
                    </form>
                </div>

                @if($securityLogs->isEmpty())
                    <div class="p-12 text-center text-xs text-slate-500 space-y-2">
                        <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto mb-2">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-7.5-6H19.5A2.25 2.25 0 0121.75 6v12A2.25 2.25 0 0119.5 20.25H4.5A2.25 2.25 0 012.25 18V6A2.25 2.25 0 014.5 3.75h7.5z" />
                            </svg>
                        </div>
                        <p class="font-bold text-slate-700 text-sm">Belum Ada Log Aktivitas</p>
                        <p class="max-w-md mx-auto text-slate-500 text-[11px]">Belum ada peristiwa keamanan yang tercatat untuk filter ini.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200">
                                <tr>
                                    <th class="py-3.5 px-4">Waktu & Ref</th>
                                    <th class="py-3.5 px-4">Aktor</th>
                                    <th class="py-3.5 px-4">Event</th>
                                    <th class="py-3.5 px-4">Deskripsi</th>
                                    <th class="py-3.5 px-4">IP & Perangkat</th>
                                    <th class="py-3.5 px-4">Metadata</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 text-slate-700 font-sans">
                                @foreach($securityLogs as $log)
                                    <tr class="hover:bg-slate-50 transition-colors align-top">
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="font-mono font-bold text-rose-900">#SEC-ACT-{{ $log->id }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $log->created_at?->translatedFormat('d M Y, H:i') }} WIB</div>
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="font-bold text-navy-900">{{ $log->actor_name ?? 'Tidak dikenal' }}</div>
                                            <div class="text-[10px] text-slate-500 font-mono">{{ $log->actor_email ?? '-' }}</div>
                                            <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[9px] font-bold uppercase tracking-wider text-slate-600">
                                                {{ $log->actor_role ?? 'guest' }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="font-bold text-slate-800">{{ $log->event_label }}</div>
                                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full border text-[9px] font-bold uppercase tracking-wider {{ $log->severity_class }}">
                                                {{ $log->severity_label }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 max-w-xs">
                                            <p class="text-[11px] leading-relaxed text-slate-700">{{ $log->description }}</p>
                                        </td>
                                        <td class="py-3.5 px-4 max-w-[220px]">
                                            <span class="inline-block px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] text-slate-600">
                                                {{ $log->ip_address ?? '-' }}
                                            </span>
                                            <div class="mt-1 text-[10px] text-slate-400 break-words">
                                                {{ \Illuminate\Support\Str::limit($log->user_agent ?? '-', 90) }}
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            @if($log->metadata)
                                                <details class="text-[10px]">
                                                    <summary class="cursor-pointer font-bold text-indigo-700 hover:underline">Lihat detail</summary>
                                                    <pre class="mt-2 p-2 rounded-lg bg-slate-50 border border-slate-200 text-[10px] text-slate-600 whitespace-pre-wrap break-words">{{ json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                                </details>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="p-4 border-t border-slate-200 bg-slate-50/50">
                        {{ $securityLogs->links() }}
                    </div>
                @endif
            </div>
        </div>
    @endif

</div>
@endsection
