<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cloudflare Turnstile (Captcha)
    |--------------------------------------------------------------------------
    | Site Key & Secret Key didapat dari dashboard Cloudflare Turnstile.
    | Verifikasi selalu dilakukan di server melalui endpoint siteverify.
    */
    'turnstile' => [
        'enabled'         => (bool) env('TURNSTILE_ENABLED', true),
        'site_key'        => env('TURNSTILE_SITE_KEY'),
        'secret_key'      => env('TURNSTILE_SECRET_KEY'),
        'verify_url'      => env('TURNSTILE_VERIFY_URL', 'https://challenges.cloudflare.com/turnstile/v0/siteverify'),
        'timeout_seconds' => (int) env('TURNSTILE_TIMEOUT_SECONDS', 10),
        // Hanya berlaku di luar production untuk demo lokal tanpa koneksi ke Cloudflare.
        'bypass'          => (bool) env('TURNSTILE_BYPASS', false),
        // Daftar hostname yang diizinkan (pisahkan dengan koma). Kosongkan untuk mengandalkan pengaturan dashboard Cloudflare.
        'allowed_hostnames' => array_values(array_filter(array_map(
            static fn (string $host): string => trim($host),
            explode(',', (string) env('TURNSTILE_ALLOWED_HOSTNAMES', ''))
        ))),
        // Dipakai oleh automated test untuk memaksa captcha tetap aktif.
        'enforce_in_tests' => false,
    ],

];
