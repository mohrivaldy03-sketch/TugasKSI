<?php

namespace App\Services;

use App\Exceptions\OtpDeliveryException;
use App\Mail\LoginOtpMail;
use App\Models\LoginOtp;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmailOtpService
{
    public const PURPOSE_LOGIN_CITIZEN = 'login_citizen';
    public const PURPOSE_LOGIN_OFFICER = 'login_officer';
    public const PURPOSE_REGISTER = 'register';

    public function isLoginOtpEnabledFor(string $portal): bool
    {
        if (!config('auth_security.otp.enabled', true)) {
            return false;
        }

        $portals = (array) config('auth_security.otp.login_portals', ['citizen', 'officer']);

        return in_array($portal, $portals, true);
    }

    public function isRegisterOtpEnabled(): bool
    {
        return (bool) config('auth_security.otp.enabled', true)
            && (bool) config('auth_security.otp.register_enabled', true);
    }

    /**
     * Terbitkan OTP 6-digit baru, hanguskan OTP lama yang aktif, dan kirim ke email tujuan.
     *
     * @throws OtpDeliveryException
     */
    public function issue(
        string $email,
        string $purpose,
        ?User $user = null,
        ?string $recipientName = null,
        ?string $ip = null,
        int $resendCount = 0
    ): LoginOtp {
        $emailHash = BlindIndex::email($email);
        $digits = max(4, (int) config('auth_security.otp.digits', 6));
        $ttlSeconds = max(60, (int) config('auth_security.otp.ttl_seconds', 300));
        $maxAttempts = max(1, (int) config('auth_security.otp.max_attempts', 5));

        $code = $this->generateNumericCode($digits);
        $codeHash = $this->hashCode((string) $emailHash, $purpose, $code);

        // Hanguskan seluruh OTP sebelumnya yang belum terpakai untuk email + tujuan yang sama
        LoginOtp::where('email_hash', $emailHash)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $now = now();
        $otp = LoginOtp::create([
            'user_id'      => $user?->id,
            'email_hash'   => $emailHash,
            'purpose'      => $purpose,
            'code_hash'    => $codeHash,
            'attempts'     => 0,
            'max_attempts' => $maxAttempts,
            'resend_count' => $resendCount,
            'last_sent_at' => $now,
            'expires_at'   => $now->copy()->addSeconds($ttlSeconds),
            'ip_hash'      => BlindIndex::value($ip),
        ]);

        try {
            Mail::to($email)->send(new LoginOtpMail(
                otpCode: $code,
                recipientName: $recipientName ?: ($user?->name ?? 'Pengguna'),
                purposeLabel: $this->purposeLabel($purpose),
                ttlMinutes: (int) ceil($ttlSeconds / 60),
                requestedAt: $now->format('d M Y, H:i:s'),
            ));
        } catch (\Throwable $e) {
            // Jangan biarkan OTP yatim tetap aktif jika pengiriman gagal
            $otp->forceFill(['consumed_at' => now()])->save();

            Log::error('Gagal mengirim email OTP melalui mailer aktif.', [
                'purpose' => $purpose,
                'mailer'  => config('mail.default'),
                'error'   => $e->getMessage(),
            ]);

            throw new OtpDeliveryException(
                'Gagal mengirim kode OTP ke alamat email Anda. Pastikan konfigurasi SMTP Gmail aktif dan koneksi internet tersedia, lalu coba lagi.',
                0,
                $e
            );
        }

        return $otp;
    }

    /**
     * Kirim ulang OTP dengan validasi cooldown dan batas maksimal pengiriman ulang.
     *
     * @return array{ok: bool, reason?: string, retry_after?: int, otp?: LoginOtp}
     *
     * @throws OtpDeliveryException
     */
    public function resend(
        LoginOtp $currentOtp,
        string $email,
        ?User $user = null,
        ?string $recipientName = null,
        ?string $ip = null
    ): array {
        $maxResends = max(0, (int) config('auth_security.otp.max_resends', 3));
        if ($currentOtp->resend_count >= $maxResends) {
            return [
                'ok'     => false,
                'reason' => 'max_resends',
            ];
        }

        $cooldownSeconds = max(10, (int) config('auth_security.otp.resend_cooldown_seconds', 60));
        $retryAfter = $currentOtp->resendAvailableIn($cooldownSeconds);
        if ($retryAfter > 0) {
            return [
                'ok'          => false,
                'reason'      => 'cooldown',
                'retry_after' => $retryAfter,
            ];
        }

        $newOtp = $this->issue(
            email: $email,
            purpose: $currentOtp->purpose,
            user: $user,
            recipientName: $recipientName,
            ip: $ip,
            resendCount: $currentOtp->resend_count + 1,
        );

        return [
            'ok'  => true,
            'otp' => $newOtp,
        ];
    }

    /**
     * Verifikasi kode OTP 6-digit secara aman (constant-time & atomic single-use).
     *
     * @return array{ok: bool, reason?: string, remaining?: int}
     */
    public function verify(LoginOtp $otp, string $email, string $purpose, string $inputCode): array
    {
        $otp->refresh();

        $expectedEmailHash = (string) BlindIndex::email($email);
        if (!hash_equals($otp->email_hash, $expectedEmailHash) || $otp->purpose !== $purpose) {
            return ['ok' => false, 'reason' => 'mismatch'];
        }

        if ($otp->isConsumed()) {
            return ['ok' => false, 'reason' => 'already_used'];
        }

        if ($otp->isExpired()) {
            return ['ok' => false, 'reason' => 'expired'];
        }

        if ($otp->isExhausted()) {
            return ['ok' => false, 'reason' => 'exhausted', 'remaining' => 0];
        }

        $digits = max(4, (int) config('auth_security.otp.digits', 6));
        $cleanCode = preg_replace('/[^0-9]/', '', trim($inputCode)) ?? '';

        $candidateHash = $this->hashCode($expectedEmailHash, $purpose, $cleanCode);
        if (strlen($cleanCode) !== $digits || !hash_equals($otp->code_hash, $candidateHash)) {
            $newAttempts = $otp->attempts + 1;
            $exhausted = $newAttempts >= $otp->max_attempts;

            $otp->forceFill([
                'attempts'    => $newAttempts,
                'consumed_at' => $exhausted ? now() : null,
            ])->save();

            return [
                'ok'        => false,
                'reason'    => $exhausted ? 'exhausted' : 'invalid_code',
                'remaining' => max(0, $otp->max_attempts - $newAttempts),
            ];
        }

        // Tandai terpakai secara atomik agar aman dari replay/race condition
        $consumedRows = LoginOtp::whereKey($otp->id)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->update(['consumed_at' => now()]);

        if ($consumedRows !== 1) {
            return ['ok' => false, 'reason' => 'already_used'];
        }

        return ['ok' => true];
    }

    public function maskEmail(string $email): string
    {
        $parts = explode('@', trim($email), 2);
        if (count($parts) !== 2) {
            return '***';
        }

        [$local, $domain] = $parts;
        $length = mb_strlen($local);

        if ($length <= 2) {
            $maskedLocal = mb_substr($local, 0, 1) . str_repeat('*', max(1, $length - 1));
        } else {
            $maskedLocal = mb_substr($local, 0, 2) . str_repeat('*', min(5, $length - 2)) . mb_substr($local, -1);
        }

        return $maskedLocal . '@' . $domain;
    }

    public function purposeLabel(string $purpose): string
    {
        return match ($purpose) {
            self::PURPOSE_LOGIN_OFFICER => 'Login Portal Petugas Lapangan',
            self::PURPOSE_REGISTER      => 'Verifikasi Pendaftaran Akun Warga',
            default                     => 'Login Portal Warga',
        };
    }

    protected function generateNumericCode(int $digits): string
    {
        $max = (10 ** $digits) - 1;

        return str_pad((string) random_int(0, $max), $digits, '0', STR_PAD_LEFT);
    }

    protected function hashCode(string $emailHash, string $purpose, string $code): string
    {
        return (string) BlindIndex::value("email_otp|{$emailHash}|{$purpose}|{$code}");
    }
}
