<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Email OTP (Gmail / SMTP) untuk Warga & Petugas
    |--------------------------------------------------------------------------
    | Admin tetap menggunakan 2FA Google Authenticator (TOTP) terpisah.
    */
    'otp' => [
        'enabled' => (bool) env('AUTH_EMAIL_OTP_ENABLED', true),
        'login_portals' => ['citizen', 'officer'],
        'register_enabled' => (bool) env('AUTH_REGISTER_OTP_ENABLED', true),
        'digits' => 6,
        'ttl_seconds' => (int) env('AUTH_OTP_TTL_SECONDS', 300), // 5 menit
        'max_attempts' => (int) env('AUTH_OTP_MAX_ATTEMPTS', 5),
        'resend_cooldown_seconds' => (int) env('AUTH_OTP_RESEND_COOLDOWN', 60),
        'max_resends' => (int) env('AUTH_OTP_MAX_RESENDS', 3),
        'challenge_session_ttl_seconds' => (int) env('AUTH_OTP_SESSION_TTL', 600), // 10 menit
    ],

    /*
    |--------------------------------------------------------------------------
    | Pembatasan Percobaan Login & Progressive Lockout
    |--------------------------------------------------------------------------
    | Setiap scope memiliki batas percobaan dan durasi kunci dasar. Jika
    | perangkat atau akun kembali terkunci dalam jendela strike_window_seconds,
    | durasi kunci akan meningkat mengikuti progressive_multipliers.
    */
    'throttle' => [
        'progressive_enabled' => (bool) env('AUTH_PROGRESSIVE_LOCKOUT', true),
        'strike_window_seconds' => (int) env('AUTH_STRIKE_WINDOW_SECONDS', 1800), // 30 menit
        'progressive_multipliers' => [1, 2, 4],
        'max_lockout_seconds' => (int) env('AUTH_MAX_LOCKOUT_SECONDS', 1800), // maks 30 menit

        'scopes' => [
            'citizen' => [
                'max_attempts' => 5,
                'decay_seconds' => 60, // 1 menit dasar -> 2m -> 4m
            ],
            'officer' => [
                'max_attempts' => 5,
                'decay_seconds' => 120, // 2 menit dasar -> 4m -> 8m
            ],
            'otp' => [
                'max_attempts' => 5,
                'decay_seconds' => 180, // 3 menit dasar -> 6m -> 12m
            ],
            'register' => [
                'max_attempts' => 5,
                'decay_seconds' => 300, // 5 menit dasar -> 10m -> 20m
            ],
        ],
    ],
];
