    </main>

    <!-- Institutional Footer Modern Navy -->
    <footer class="bg-navy-950 text-slate-400 text-sm mt-20 border-t border-navy-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                
                <!-- Col 1: Instansi & Dasar Hukum -->
                <div class="md:col-span-2 space-y-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-primary-700 to-primary-500 text-white flex items-center justify-center shadow-md shadow-primary-500/20">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-.778.099-1.533.284-2.253" />
                            </svg>
                        </div>
                        <div>
                            <span class="block text-white font-extrabold text-base leading-tight">SISTEM PENGADUAN LINGKUNGAN</span>
                            <span class="block text-xs text-primary-400 font-semibold">Portal Pelayanan Publik & Tanggap Masalah Lingkungan</span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed max-w-md">
                        Platform digital pelayanan terpadu untuk memfasilitasi pelaporan kerusakan fasilitas umum, timbunan sampah, saluran air tersumbat, dan pencemaran lingkungan hidup demi lingkungan yang sehat dan tertata.
                    </p>
                    <div class="text-[11px] text-slate-400 border-l-2 border-primary-600 pl-3">
                        <span class="font-bold text-slate-300">Dasar Hukum:</span><br>
                        UU RI No. 32 Tahun 2009 tentang Perlindungan & Pengelolaan Lingkungan Hidup serta UU No. 25 Tahun 2009 tentang Pelayanan Publik.
                    </div>
                </div>

                <!-- Col 2: Tautan Layanan -->
                <div>
                    <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider mb-3">Layanan Pengaduan</h4>
                    <ul class="space-y-2 text-xs">
                        <li><a href="<?= baseUrl('index.php') ?>" class="hover:text-primary-400 transition-colors">Semua Laporan Publik</a></li>
                        <li><a href="<?= baseUrl('create_report.php') ?>" class="hover:text-primary-400 transition-colors">Ajukan Pengaduan Baru</a></li>
                        <li><a href="<?= baseUrl('map.php') ?>" class="hover:text-primary-400 transition-colors">Peta Sebaran Titik Masalah</a></li>
                        <li><a href="<?= baseUrl('login.php') ?>" class="hover:text-primary-400 transition-colors">Portal Masuk Akun</a></li>
                    </ul>
                </div>

                <!-- Col 3: Posko & Kontak Resmi -->
                <div>
                    <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider mb-3">Posko Respons Lapangan</h4>
                    <ul class="space-y-2 text-xs text-slate-400">
                        <li class="flex items-start space-x-2">
                            <span class="text-slate-300 font-medium">Jam Kerja:</span>
                            <span>Senin - Jumat (08.00 - 17.00 WIB)</span>
                        </li>
                        <li class="flex items-start space-x-2">
                            <span class="text-slate-300 font-medium">Layanan Tanggap:</span>
                            <span>Siaga Kebersihan & Fasilitas</span>
                        </li>
                        <li class="flex items-start space-x-2">
                            <span class="text-slate-300 font-medium">Email:</span>
                            <span class="text-primary-300 font-mono">pengaduan@lingkungan.go.id</span>
                        </li>
                        <li class="flex items-start space-x-2">
                            <span class="text-slate-300 font-medium">Privasi:</span>
                            <span>Kerahasiaan Identitas Pelapor Terlindungi</span>
                        </li>
                    </ul>
                </div>

            </div>

            <!-- Bottom Sub-Footer -->
            <div class="mt-10 pt-6 border-t border-navy-900 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-400">
                <p>© 2026 Sistem Pengaduan Lingkungan Terpadu. Seluruh hak cipta dilindungi undang-undang.</p>
                <div class="flex items-center space-x-4 mt-3 sm:mt-0 text-[11px]">
                    <span class="hover:text-slate-300 cursor-pointer">Pedoman Pelaporan</span>
                    <span>•</span>
                    <span class="hover:text-slate-300 cursor-pointer">Kebijakan Privasi</span>
                    <span>•</span>
                    <span class="hover:text-slate-300 cursor-pointer">Keamanan Sistem Informasi</span>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>
