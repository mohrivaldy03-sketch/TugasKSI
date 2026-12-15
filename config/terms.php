<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Versi Syarat & Ketentuan Aktif
    |--------------------------------------------------------------------------
    | Naikkan versi ini (mis. '1.1') apabila ada pembaruan klausul hukum/keamanan.
    | Seluruh peran pada `required_roles` otomatis diminta menyetujui ulang.
    */
    'current_version' => '1.0',

    'effective_date' => '25 November 2026',

    /*
    |--------------------------------------------------------------------------
    | Cakupan Peran Wajib Persetujuan T&C (Ketiga Role)
    |--------------------------------------------------------------------------
    */
    'required_roles' => ['citizen', 'officer', 'admin'],

    /*
    |--------------------------------------------------------------------------
    | Klausul Khusus Per Peran (Role-Specific Integrity & Terms)
    |--------------------------------------------------------------------------
    */
    'roles' => [
        'citizen' => [
            'badge'       => 'Warga / Pelapor Umum',
            'title'       => 'Syarat & Ketentuan Penggunaan Layanan Pelapor Warga',
            'subtitle'    => 'Persetujuan perlindungan data pribadi, etika pelaporan publik, dan tanggung jawab hukum pelapor sesuai UU No. 25 Tahun 2009 & UU No. 32 Tahun 2009.',
            'checkbox'    => 'Saya telah membaca, memahami, dan menyetujui Syarat & Ketentuan serta Kebijakan Privasi Portal Lapor Lingkungan sebagai Warga Pelapor.',
            'clauses'     => [
                [
                    'title' => '1. Kebenaran Laporan & Larangan Fitnah/Hoaks',
                    'body'  => 'Setiap pengaduan, titik koordinat GPS, serta foto bukti yang dikirimkan harus berdasarkan kondisi faktual yang nyata. Pelapor dilarang keras mengunggah laporan fiktif, ujaran kebencian, atau konten manipulatif.',
                ],
                [
                    'title' => '2. Privasi Mode Anonim & Pengecualian Audit Hukum',
                    'body'  => 'Jika pelapor memilih Mode Anonim Terproteksi, nama, email, dan nomor telepon disamarkan dari publik dan Petugas Lapangan. Identitas asli hanya dapat dibuka oleh Administrator Sistem disertai alasan hukum yang dicatat permanen dalam Security Audit Trail.',
                ],
                [
                    'title' => '3. Keamanan Akun & Saluran Klarifikasi',
                    'body'  => 'Pengguna bertanggung jawab menjaga kerahasiaan kredensial akun dan hanya menggunakan ruang klarifikasi untuk komunikasi teknis penanganan pengaduan.',
                ],
            ],
        ],
        'officer' => [
            'badge'       => 'Petugas Lapangan Operasional',
            'title'       => 'Pakta Integritas & Kode Etik Petugas Lapangan',
            'subtitle'    => 'Komitmen operasional staf dinas pelaksana dalam menangani pengaduan masyarakat secara objektif, amanah, dan akuntabel.',
            'checkbox'    => 'Saya menyatakan tunduk pada Pakta Integritas Petugas Lapangan, Syarat & Ketentuan, serta menjaga kerahasiaan data pengaduan.',
            'clauses'     => [
                [
                    'title' => '1. Kerahasiaan Informasi & Perlindungan Pelapor',
                    'body'  => 'Petugas wajib menghormati proteksi anonimitas pelapor dan dilarang keras menyebarluaskan data aduan, koordinat sensitif, atau percakapan klarifikasi ke pihak luar yang tidak berwenang.',
                ],
                [
                    'title' => '2. Integritas Verifikasi & Bukti Penyelesaian',
                    'body'  => 'Setiap perubahan status (Diproses, Selesai, Ditolak), catatan lapangan, dan foto dokumentasi penyelesaian harus mencerminkan kondisi fisik sebenarnya di lapangan dan tercatat pada garis waktu audit.',
                ],
                [
                    'title' => '3. Larangan Penyalahgunaan Wewenang Operasional',
                    'body'  => 'Petugas dilarang memanipulasi antrean laporan, meminta imbalan dalam bentuk apa pun, atau menyalahgunakan akses ruang petugas di luar tugas kedinasan.',
                ],
            ],
        ],
        'admin' => [
            'badge'       => 'Administrator Sistem (Privileged Access)',
            'title'       => 'Pakta Integritas Privileged Access & Kepatuhan Audit Administrator',
            'subtitle'    => 'Ketentuan keamanan tingkat tinggi bagi pengelola otoritas sistem, manajemen peran, dan audit pembukaan identitas pelapor anonim.',
            'checkbox'    => 'Saya memahami tanggung jawab hukum Privileged Access serta menyetujui Pakta Integritas Administrator, Syarat & Ketentuan, dan Kebijakan Privasi.',
            'clauses'     => [
                [
                    'title' => '1. Prinsip Zero-Trust pada Pembukaan Identitas (Unmasking)',
                    'body'  => 'Wewenang membuka identitas pelapor anonim hanya boleh digunakan untuk investigasi hukum atau keadaan darurat yang sah. Setiap tindakan pembukaan identitas dicatat permanen beserta alasan, waktu, dan alamat IP dalam Security Audit Trail.',
                ],
                [
                    'title' => '2. Tata Kelola Peran & Pemisahan Akses (RBAC)',
                    'body'  => 'Administrator wajib menerapkan prinsip least privilege dalam menambah akun petugas atau mengubah peran pengguna, serta menjaga keamanan kredensial dan autentikasi dua faktor (2FA) secara ketat.',
                ],
                [
                    'title' => '3. Akuntabilitas & Jejak Non-Repudiation',
                    'body'  => 'Seluruh tindakan administratif tunduk pada hukum perlindungan data pribadi yang berlaku dan persetujuan ini tercatat sebagai bukti kepatuhan keamanan sistem informasi.',
                ],
            ],
        ],
    ],
];
