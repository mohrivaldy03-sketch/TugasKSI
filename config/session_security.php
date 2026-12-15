<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Idle / Inactivity Timeout (Detik)
    |--------------------------------------------------------------------------
    | Durasi maksimal pengguna terautentikasi boleh diam tanpa aktivitas
    | sebelum sesi diakhiri otomatis dan diarahkan kembali ke landing page.
    */
    'idle_timeout_seconds' => (int) env('SESSION_IDLE_TIMEOUT', 900), // 15 menit

    /*
    |--------------------------------------------------------------------------
    | Peringatan Sebelum Logout Otomatis (Detik)
    |--------------------------------------------------------------------------
    | Modal peringatan hitung mundur akan muncul sekian detik sebelum
    | idle timeout tercapai.
    */
    'idle_warning_seconds' => (int) env('SESSION_IDLE_WARNING', 60), // 60 detik

    /*
    |--------------------------------------------------------------------------
    | Single Active Session (1 Akun = 1 Browser Aktif)
    |--------------------------------------------------------------------------
    | Jika diaktifkan, login dari browser/perangkat berbeda akan otomatis
    | mengakhiri sesi pada browser sebelumnya.
    */
    'single_session_enabled' => (bool) env('SESSION_SINGLE_ACTIVE', true),

    /*
    |--------------------------------------------------------------------------
    | Interval Heartbeat Pengecekan Status Sesi (Detik)
    |--------------------------------------------------------------------------
    | Seberapa sering browser memeriksa apakah sesi masih aktif (tidak
    | digantikan oleh login di browser lain).
    */
    'heartbeat_interval_seconds' => (int) env('SESSION_HEARTBEAT_INTERVAL', 15),

    /*
    |--------------------------------------------------------------------------
    | Redirect Guest Saat Display Diam
    |--------------------------------------------------------------------------
    | Jika true, pengunjung yang belum login di sub-halaman juga diarahkan
    | ke landing page saat display diam. Default false (hanya user login).
    */
    'redirect_guests_on_idle' => (bool) env('SESSION_REDIRECT_GUESTS_ON_IDLE', false),
];
