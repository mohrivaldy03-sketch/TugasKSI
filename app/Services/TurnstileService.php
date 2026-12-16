<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TurnstileService
{
    public const RESPONSE_FIELD = 'cf-turnstile-response';

    /**
     * Apakah fitur captcha diaktifkan lewat konfigurasi.
     */
    public function isEnabled(): bool
    {
        return (bool) config('services.turnstile.enabled', true);
    }

    /**
     * Penentuan apakah captcha dilewati pada lingkungan saat ini.
     *
     * - Production tidak pernah melewati captcha.
     * - Automated test melewati captcha secara otomatis kecuali enforce_in_tests=true.
     * - Demo lokal dapat memakai TURNSTILE_BYPASS=true.
     */
    public function isBypassed(): bool
    {
        if (app()->environment('production')) {
            return false;
        }

        if (app()->runningUnitTests()) {
            return ! (bool) config('services.turnstile.enforce_in_tests', false);
        }

        return (bool) config('services.turnstile.bypass', false);
    }

    /**
     * Captcha aktif jika diizinkan, tidak di-bypass, dan kredensial tersedia.
     */
    public function isActive(): bool
    {
        return $this->isEnabled()
            && ! $this->isBypassed()
            && filled(config('services.turnstile.site_key'))
            && filled(config('services.turnstile.secret_key'));
    }

    public function siteKey(): ?string
    {
        $siteKey = config('services.turnstile.site_key');

        return is_string($siteKey) && $siteKey !== '' ? $siteKey : null;
    }

    /**
     * Verifikasi token Turnstile ke endpoint siteverify Cloudflare.
     *
     * @return array{ok: bool, reason: string, error_codes?: array<int, string>, hostname?: string, action?: string}
     */
    public function verify(string $token, ?string $ip = null, ?string $expectedAction = null): array
    {
        if (! $this->isActive()) {
            return ['ok' => true, 'reason' => 'not_active'];
        }

        $token = trim($token);
        if ($token === '') {
            return ['ok' => false, 'reason' => 'missing_token', 'error_codes' => []];
        }

        $payload = [
            'secret'   => (string) config('services.turnstile.secret_key'),
            'response' => $token,
        ];

        if (is_string($ip) && $ip !== '') {
            $payload['remoteip'] = $ip;
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->connectTimeout(min(5, $this->timeout()))
                ->timeout($this->timeout())
                ->post((string) config('services.turnstile.verify_url'), $payload);
        } catch (Throwable $e) {
            Log::warning('Cloudflare Turnstile tidak dapat dihubungi.', [
                'error' => $e->getMessage(),
            ]);

            // Fail-closed: kegagalan jaringan tidak boleh meloloskan permintaan.
            return ['ok' => false, 'reason' => 'verification_unavailable', 'error_codes' => []];
        }

        if (! $response->successful()) {
            Log::warning('Cloudflare Turnstile mengembalikan status HTTP tidak normal.', [
                'status' => $response->status(),
            ]);

            return ['ok' => false, 'reason' => 'verification_http_error', 'error_codes' => []];
        }

        $data = $response->json();
        if (! is_array($data)) {
            return ['ok' => false, 'reason' => 'invalid_response', 'error_codes' => []];
        }

        $success = ($data['success'] ?? false) === true;
        $errorCodes = is_array($data['error_codes'] ?? null)
            ? array_values(array_map('strval', $data['error_codes']))
            : [];

        if (! $success) {
            return [
                'ok'          => false,
                'reason'      => $this->reasonFromErrorCodes($errorCodes),
                'error_codes' => $errorCodes,
            ];
        }

        $action = isset($data['action']) && is_string($data['action']) ? $data['action'] : '';
        if ($expectedAction !== null && $expectedAction !== '' && ! hash_equals($expectedAction, $action)) {
            return ['ok' => false, 'reason' => 'action_mismatch', 'error_codes' => []];
        }

        $hostname = isset($data['hostname']) && is_string($data['hostname'])
            ? strtolower($data['hostname'])
            : '';

        $allowedHostnames = config('services.turnstile.allowed_hostnames', []);
        if (is_array($allowedHostnames) && $allowedHostnames !== []) {
            $allowed = array_map(
                static fn ($host): string => strtolower((string) $host),
                $allowedHostnames
            );

            if ($hostname === '' || ! in_array($hostname, $allowed, true)) {
                return ['ok' => false, 'reason' => 'hostname_mismatch', 'error_codes' => []];
            }
        }

        return [
            'ok'          => true,
            'reason'      => 'verified',
            'error_codes' => [],
            'hostname'    => $hostname,
            'action'      => $action,
        ];
    }

    /**
     * Catat kegagalan captcha ke activity log keamanan.
     *
     * @param  array<int, string>  $errorCodes
     */
    public function logFailure(string $action, string $reason, array $errorCodes = []): void
    {
        app(ActivityLogger::class)->log('captcha_failed', 'Verifikasi keamanan Cloudflare Turnstile gagal.', [
            'metadata' => [
                'action'      => $action,
                'reason'      => $reason,
                'error_codes' => array_values(array_map('strval', $errorCodes)),
            ],
        ]);
    }

    protected function timeout(): int
    {
        return max(1, (int) config('services.turnstile.timeout_seconds', 10));
    }

    /**
     * @param  array<int, string>  $codes
     */
    protected function reasonFromErrorCodes(array $codes): string
    {
        foreach ($codes as $code) {
            return match ($code) {
                'missing-input-response' => 'missing_token',
                'timeout-or-duplicate'   => 'token_expired_or_duplicate',
                'invalid-input-response' => 'invalid_token',
                'invalid-input-secret'   => 'invalid_secret',
                default                  => 'verification_failed',
            };
        }

        return 'verification_failed';
    }
}
