<?php

namespace App\Services;

use Illuminate\Support\Str;

class TwoFactorService
{
    protected const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Generate standard 16-character Base32 secret key
     */
    public function generateSecretKey(int $length = 16): string
    {
        $secret = '';
        $alphabetLength = strlen(self::BASE32_ALPHABET);

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, $alphabetLength - 1)];
        }

        return $secret;
    }

    /**
     * Generate 6-digit TOTP code (RFC 6238) for given timestamp (default: current time)
     */
    public function getCode(string $secret, ?int $timestamp = null): string
    {
        $timestamp = $timestamp ?? time();
        $timeSlice = (int) floor($timestamp / 30);

        // 8-byte big-endian binary counter
        $binaryTime = pack('N*', 0) . pack('N*', $timeSlice);
        $binaryKey = $this->base32Decode($secret);

        $hash = hash_hmac('sha1', $binaryTime, $binaryKey, true);

        // Dynamic truncation (RFC 4226)
        $offset = ord(substr($hash, -1)) & 0x0f;
        $truncatedHash = substr($hash, $offset, 4);

        $code = unpack('N', $truncatedHash)[1] & 0x7fffffff;
        $pin = $code % 1000000;

        return str_pad((string) $pin, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Verify OTP with tolerance window (default ±1 window = ±30 seconds)
     */
    public function verify(string $secret, string $code, int $window = 1): bool
    {
        $cleanCode = preg_replace('/[^0-9]/', '', $code);
        if (strlen($cleanCode) !== 6) {
            return false;
        }

        $currentTime = time();

        for ($i = -$window; $i <= $window; $i++) {
            $expectedCode = $this->getCode($secret, $currentTime + ($i * 30));
            if (hash_equals($expectedCode, $cleanCode)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate list of emergency recovery codes
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(5) . '-' . Str::random(5));
        }
        return $codes;
    }

    /**
     * Generate standard otpauth URL for Google Authenticator / Microsoft Authenticator
     */
    public function getQrCodeUrl(string $company, string $email, string $secret): string
    {
        $account = rawurlencode($email);
        $issuer = rawurlencode($company);

        return "otpauth://totp/{$issuer}:{$account}?secret={$secret}&issuer={$issuer}&algorithm=SHA1&digits=6&period=30";
    }

    /**
     * Base32 Decoder (RFC 4648)
     */
    public function base32Decode(string $base32): string
    {
        $base32 = strtoupper(trim($base32));
        $base32 = rtrim($base32, '=');

        if ($base32 === '') {
            return '';
        }

        $binaryString = '';
        $length = strlen($base32);

        for ($i = 0; $i < $length; $i++) {
            $char = $base32[$i];
            $pos = strpos(self::BASE32_ALPHABET, $char);
            if ($pos === false) {
                continue;
            }
            $binaryString .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $binaryLength = strlen($binaryString);
        $output = '';

        for ($j = 0; $j + 8 <= $binaryLength; $j += 8) {
            $output .= chr(bindec(substr($binaryString, $j, 8)));
        }

        return $output;
    }
}
