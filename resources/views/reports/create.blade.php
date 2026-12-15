@extends('layouts.app')

@section('title', 'Ajukan Pengaduan Masalah Lingkungan')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-10">
    
    <!-- Header Formulir -->
    <div class="mb-8 border-b border-slate-200 pb-5">
        <div class="flex items-center space-x-2 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
            <a href="{{ route('home') }}" class="hover:text-primary-600">Beranda</a>
            <span>/</span>
            <span class="text-navy-900 font-bold">Formulir Pengaduan</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">Formulir Pengaduan Masalah Lingkungan</h1>
        <p class="text-xs sm:text-sm text-slate-600 mt-1">
            Laporan Anda akan dicatat dalam register resmi. Pastikan menyertakan keterangan lokasi dan bukti visual yang akurat.
        </p>
    </div>

    <!-- Formulir Utama -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('reports.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <input type="hidden" id="latitude" name="latitude" value="{{ old('latitude', '-6.20880000') }}">
            <input type="hidden" id="longitude" name="longitude" value="{{ old('longitude', '106.84560000') }}">

            <!-- Profil Pelapor (Readonly Box) -->
            <div class="p-4 bg-primary-50/60 border border-primary-100 rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                <div>
                    <span class="block text-primary-700 font-bold uppercase tracking-wider text-[10px]">Identitas Penanggung Jawab Laporan:</span>
                    <span class="font-bold text-navy-900 text-sm">{{ Auth::user()->name }}</span>
                    <span class="text-slate-500 ml-2">({{ Auth::user()->email }})</span>
                </div>
                <div class="text-primary-700 font-semibold text-[11px] sm:text-right">
                    Terverifikasi via akun warga resmi
                </div>
            </div>

            <!-- Judul Pengaduan -->
            <div>
                <label for="title" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Judul Pengaduan <span class="text-rose-600">*</span>
                </label>
                <input type="text" id="title" name="title" required
                       value="{{ old('title') }}"
                       placeholder="Contoh: Saluran Drainase Meluap dan Mampet Akibat Tumpukan Sampah di Jalan Mawar"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 placeholder-slate-400 transition-all">
                <span class="block text-[11px] text-slate-500 mt-1">Gunakan judul ringkas yang mencerminkan inti permasalahan.</span>
            </div>

            <!-- Kategori Masalah -->
            <div>
                <label for="category_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Klasifikasi Kategori Lingkungan <span class="text-rose-600">*</span>
                </label>
                <select id="category_id" name="category_id" required
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 transition-all">
                    <option value="">-- Pilih Klasifikasi Bidang Masalah --</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (old('category_id') == $cat->id) ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Alamat & Lokasi -->
            <div>
                <label for="address" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Alamat Lengkap / Patokan Lokasi <span class="text-rose-600">*</span>
                </label>
                <input type="text" id="address" name="address" required
                       value="{{ old('address') }}"
                       placeholder="Contoh: Jl. Merpati No. 12, RT 02/RW 04, Depan Pos Ronda Kelurahan Sukamaju"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 placeholder-slate-400 transition-all">
            </div>

            <!-- Peta Pinpoint Lokasi Interaktif -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Tandai Titik Koordinat pada Peta Digital
                    </label>
                    <button type="button" id="btn-gps" class="text-xs text-primary-600 hover:text-primary-800 font-bold inline-flex items-center space-x-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                        </svg>
                        <span>Gunakan Lokasi Perangkat Saya (GPS)</span>
                    </button>
                </div>
                <div class="border border-slate-200 rounded-xl overflow-hidden shadow-2xs">
                    <div id="picker-map" class="w-full h-64 bg-slate-100"></div>
                </div>
                <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500">
                    <span>Geser penanda peta atau klik langsung pada titik masalah yang tepat.</span>
                    <span id="coords-display" class="font-mono text-slate-700 font-semibold">Lat: -6.208800, Lng: 106.845600</span>
                </div>
            </div>

            <!-- Uraian Deskripsi Masalah -->
            <div>
                <label for="description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Uraian Deskripsi & Kronologi Masalah <span class="text-rose-600">*</span>
                </label>
                <textarea id="description" name="description" rows="5" required
                          placeholder="Jelaskan secara mendetail kondisi lapangan, perkiraan lama kejadian, tingkat keparahan, serta dampaknya bagi aktivitas masyarakat di sekitar..."
                          class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 bg-slate-50 placeholder-slate-400 transition-all">{{ old('description') }}</textarea>
            </div>

            <!-- Unggah Foto Bukti Dokumentasi -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Unggah Berkas Foto Bukti Kondisi Lapangan (Opsional)
                </label>
                <div class="border-2 border-dashed border-slate-300 rounded-xl p-6 text-center bg-slate-50 hover:bg-blue-50/30 hover:border-primary-400 transition-all cursor-pointer relative" id="dropzone">
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" onchange="previewImage(this)">
                    <div id="dropzone-text" class="space-y-1.5">
                        <svg class="w-8 h-8 text-primary-500 mx-auto" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                        </svg>
                        <p class="text-xs font-semibold text-slate-700">Pilih berkas foto atau seret dan lepas gambar ke sini</p>
                        <p class="text-[11px] text-slate-500">Maksimal 5 MB (Format: JPG, PNG, atau WebP)</p>
                    </div>
                    <!-- Preview Container -->
                    <div id="image-preview-container" class="hidden mt-3">
                        <img id="image-preview" src="#" alt="Pratinjau Foto" class="max-h-48 mx-auto rounded-xl border border-slate-300 shadow-xs">
                        <button type="button" onclick="clearImage()" class="mt-2 text-xs text-rose-600 font-semibold hover:underline">Hapus Foto Terpilih</button>
                    </div>
                </div>
            </div>

            <!-- Pengaturan Privasi & Keamanan Pelapor -->
            <div class="p-4 bg-blue-50/60 border border-blue-200/90 rounded-xl space-y-3">
                <div class="flex items-start space-x-3">
                    <input type="checkbox" id="is_anonymous" name="is_anonymous" value="1" {{ old('is_anonymous') ? 'checked' : '' }}
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <label for="is_anonymous" class="text-xs text-slate-700">
                        <strong class="font-bold text-navy-900 flex items-center space-x-1.5">
                            <span>Sembunyikan Nama Saya (Anonim)</span>
                            <span class="text-[10px] bg-emerald-100 text-emerald-800 font-semibold px-2 py-0.5 rounded-full">Direkomendasikan</span>
                        </strong>
                        <span class="text-slate-600 text-[11px] block mt-1 leading-relaxed">
                            Nama, email, dan nomor telepon Anda disembunyikan dari publik dan Petugas Lapangan. Hanya administrator yang dapat membukanya untuk keperluan investigasi resmi.
                        </span>
                    </label>
                </div>

                <div class="flex items-start space-x-3 border-t border-blue-200/60 pt-3">
                    <input type="checkbox" id="agreement" name="agreement" value="1" required {{ old('agreement') ? 'checked' : '' }}
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <label for="agreement" class="text-xs text-slate-700">
                        <strong class="font-bold text-navy-900">Pernyataan Kebenaran Data Faktual & Bebas Fitnah <span class="text-rose-600">*</span></strong><br>
                        <span class="text-slate-500 text-[11px]">Saya menyatakan bahwa laporan ini diajukan atas dasar kejadian nyata faktual demi kepentingan umum lingkungan hidup dan bebas dari laporan palsu.</span>
                    </label>
                </div>
            </div>

            <!-- Tombol Submit -->
            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-200">
                <a href="{{ route('home') }}" class="px-5 py-2.5 text-xs font-semibold text-slate-700 hover:text-navy-900 border border-slate-200 rounded-xl hover:bg-slate-50 transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-bold text-sm rounded-xl shadow-md shadow-primary-500/20 transition-all">
                    Kirim Pengaduan Resmi
                </button>
            </div>

        </form>
    </div>

</div>
@endsection

@push('scripts')
<script>
let map, marker;

document.addEventListener('DOMContentLoaded', function() {
    const defaultLat = parseFloat(document.getElementById('latitude').value) || -6.2088;
    const defaultLng = parseFloat(document.getElementById('longitude').value) || 106.8456;

    map = L.map('picker-map').setView([defaultLat, defaultLng], 14);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap kontributor'
    }).addTo(map);

    marker = L.marker([defaultLat, defaultLng], {
        draggable: true
    }).addTo(map);

    function updateCoords(lat, lng) {
        document.getElementById('latitude').value = lat.toFixed(8);
        document.getElementById('longitude').value = lng.toFixed(8);
        document.getElementById('coords-display').innerText = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
    }

    marker.on('dragend', function(e) {
        const pos = e.target.getLatLng();
        updateCoords(pos.lat, pos.lng);
    });

    map.on('click', function(e) {
        marker.setLatLng(e.latlng);
        updateCoords(e.latlng.lat, e.latlng.lng);
    });

    document.getElementById('btn-gps').addEventListener('click', function() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(pos) {
                const userLat = pos.coords.latitude;
                const userLng = pos.coords.longitude;
                map.setView([userLat, userLng], 16);
                marker.setLatLng([userLat, userLng]);
                updateCoords(userLat, userLng);
            }, function() {
                alert('Tidak dapat mendeteksi lokasi perangkat. Pastikan izin lokasi aktif.');
            });
        } else {
            alert('Peramban Anda tidak mendukung penentuan lokasi otomatis.');
        }
    });
});

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('image-preview').src = e.target.result;
            document.getElementById('image-preview-container').classList.remove('hidden');
            document.getElementById('dropzone-text').classList.add('hidden');
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function clearImage() {
    const input = document.getElementById('photo');
    input.value = '';
    document.getElementById('image-preview').src = '#';
    document.getElementById('image-preview-container').classList.add('hidden');
    document.getElementById('dropzone-text').classList.remove('hidden');
}
</script>
@endpush
