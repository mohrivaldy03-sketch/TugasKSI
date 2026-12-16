<?php

namespace App\Rules;

use App\Services\TurnstileService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Turnstile implements ValidationRule
{
    /**
     * Tetap dijalankan meski field token tidak dikirim, agar token kosong
     * ditolak saat captcha aktif.
     */
    public bool $implicit = true;

    public function __construct(protected string $action) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $service = app(TurnstileService::class);

        if (! $service->isActive()) {
            return;
        }

        $token = is_string($value) ? $value : '';
        $result = $service->verify($token, request()->ip(), $this->action);

        if (! $result['ok']) {
            $service->logFailure($this->action, (string) $result['reason'], $result['error_codes'] ?? []);

            $fail('Verifikasi keamanan Cloudflare gagal atau telah kedaluwarsa. Silakan selesaikan ulang tantangan keamanan lalu coba lagi.');
        }
    }
}
