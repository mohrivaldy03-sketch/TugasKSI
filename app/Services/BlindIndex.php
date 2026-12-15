<?php

namespace App\Services;

class BlindIndex
{
    /**
     * Create a deterministic blind index for an email address.
     */
    public static function email(?string $value): ?string
    {
        return self::hash(self::normalizeEmail($value));
    }

    /**
     * Create a deterministic blind index for a phone number.
     */
    public static function phone(?string $value): ?string
    {
        return self::hash(self::normalizePhone($value));
    }

    /**
     * Create a deterministic blind index for a generic value (for example an IP address).
     */
    public static function value(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim($value);

        return $normalized === '' ? null : self::hash($normalized);
    }

    public static function normalizeEmail(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = mb_strtolower(trim($value));

        return $normalized === '' ? null : $normalized;
    }

    public static function normalizePhone(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = preg_replace('/\D+/', '', $value);

        return $normalized === '' ? null : $normalized;
    }

    protected static function hash(?string $normalized): ?string
    {
        if ($normalized === null || $normalized === '') {
            return null;
        }

        return hash_hmac('sha256', $normalized, self::key());
    }

    protected static function key(): string
    {
        $key = (string) config('app.blind_index_key');

        if ($key === '') {
            $key = (string) config('app.key');
        }

        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);

            if ($decoded !== false) {
                $key = $decoded;
            }
        }

        return $key;
    }
}
