<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class LoginThrottleService
{
    /**
     * Periksa apakah perangkat (IP) atau akun (email) sedang terkunci.
     *
     * @return array{locked: bool, scope: ?string, retry_after: int, max_attempts: int, strike_level: int}
     */
    public function checkLockout(string $scope, string $ip, ?string $identifier = null): array
    {
        $cfg = $this->scopeConfig($scope);
        $maxAttempts = (int) $cfg['max_attempts'];

        $ipKey = $this->deviceKey($scope, $ip);
        $accKey = $this->accountKey($scope, $identifier);

        $ipLocked = RateLimiter::tooManyAttempts($ipKey, $maxAttempts);
        $accLocked = $accKey !== null && RateLimiter::tooManyAttempts($accKey, $maxAttempts);

        if (!$ipLocked && !$accLocked) {
            return [
                'locked'       => false,
                'scope'        => null,
                'retry_after'  => 0,
                'max_attempts' => $maxAttempts,
                'strike_level' => 0,
            ];
        }

        $ipSeconds = $ipLocked ? RateLimiter::availableIn($ipKey) : 0;
        $accSeconds = $accLocked ? RateLimiter::availableIn($accKey) : 0;
        $retryAfter = max(1, $ipSeconds, $accSeconds);

        $lockScope = $ipLocked && (!$accLocked || $ipSeconds >= $accSeconds) ? 'device' : 'account';

        $ipStrikes = $ipLocked ? (int) Cache::get($this->deviceStrikeKey($scope, $ip), 1) : 0;
        $accStrikes = ($accLocked && $identifier !== null)
            ? (int) Cache::get($this->accountStrikeKey($scope, $identifier), 1)
            : 0;

        return [
            'locked'       => true,
            'scope'        => $lockScope,
            'retry_after'  => $retryAfter,
            'max_attempts' => $maxAttempts,
            'strike_level' => max(1, $ipStrikes, $accStrikes),
        ];
    }

    /**
     * Catat kegagalan pada perangkat dan (opsional) akun dengan Progressive Lockout.
     *
     * @return array{locked: bool, scope: string, remaining: int, retry_after: int, max_attempts: int, strike_level: int}
     */
    public function recordFailure(string $scope, string $ip, ?string $identifier = null): array
    {
        $cfg = $this->scopeConfig($scope);
        $maxAttempts = (int) $cfg['max_attempts'];
        $baseDecay = (int) $cfg['decay_seconds'];
        $strikeWindow = (int) config('auth_security.throttle.strike_window_seconds', 1800);

        $ipKey = $this->deviceKey($scope, $ip);
        $ipStrikeKey = $this->deviceStrikeKey($scope, $ip);
        $ipStrikes = (int) Cache::get($ipStrikeKey, 0);
        $ipDecay = $this->decayForStrike($baseDecay, $ipStrikes);

        RateLimiter::hit($ipKey, $ipDecay);
        $ipRemaining = RateLimiter::remaining($ipKey, $maxAttempts);
        $ipLockedNow = $ipRemaining <= 0;
        $ipStrikeLevel = $ipStrikes;

        if ($ipLockedNow) {
            $ipStrikeLevel = $ipStrikes + 1;
            Cache::put($ipStrikeKey, $ipStrikeLevel, $strikeWindow);
        }

        $accKey = $this->accountKey($scope, $identifier);
        $accRemaining = null;
        $accLockedNow = false;
        $accStrikeLevel = 0;

        if ($accKey !== null && $identifier !== null) {
            $accStrikeKey = $this->accountStrikeKey($scope, $identifier);
            $accStrikes = (int) Cache::get($accStrikeKey, 0);
            $accDecay = $this->decayForStrike($baseDecay, $accStrikes);

            RateLimiter::hit($accKey, $accDecay);
            $accRemaining = RateLimiter::remaining($accKey, $maxAttempts);
            $accLockedNow = $accRemaining <= 0;
            $accStrikeLevel = $accStrikes;

            if ($accLockedNow) {
                $accStrikeLevel = $accStrikes + 1;
                Cache::put($accStrikeKey, $accStrikeLevel, $strikeWindow);
            }
        }

        $remaining = $accRemaining !== null ? min($ipRemaining, $accRemaining) : $ipRemaining;
        $locked = $ipLockedNow || $accLockedNow;

        $ipSeconds = $ipLockedNow ? RateLimiter::availableIn($ipKey) : 0;
        $accSeconds = ($accKey !== null && $accLockedNow) ? RateLimiter::availableIn($accKey) : 0;
        $retryAfter = $locked ? max(1, $ipSeconds, $accSeconds) : 0;
        $lockScope = $ipLockedNow && (!$accLockedNow || $ipSeconds >= $accSeconds) ? 'device' : 'account';

        return [
            'locked'       => $locked,
            'scope'        => $lockScope,
            'remaining'    => max(0, $remaining),
            'retry_after'  => $retryAfter,
            'max_attempts' => $maxAttempts,
            'strike_level' => $locked ? max(1, $ipStrikeLevel, $accStrikeLevel) : 0,
        ];
    }

    /**
     * Bersihkan catatan kegagalan & eskalasi strike saat autentikasi berhasil.
     */
    public function clear(string $scope, string $ip, ?string $identifier = null): void
    {
        RateLimiter::clear($this->deviceKey($scope, $ip));
        Cache::forget($this->deviceStrikeKey($scope, $ip));

        $accKey = $this->accountKey($scope, $identifier);
        if ($accKey !== null && $identifier !== null) {
            RateLimiter::clear($accKey);
            Cache::forget($this->accountStrikeKey($scope, $identifier));
        }
    }

    /**
     * Ambil informasi lockout perangkat saat ini untuk tampilan halaman GET.
     *
     * @return array{seconds: int, strike_level: int}
     */
    public function getDeviceLockout(string $scope, string $ip, int $sessionSeconds = 0, int $sessionStrikeLevel = 0): array
    {
        $cfg = $this->scopeConfig($scope);
        $maxAttempts = (int) $cfg['max_attempts'];
        $ipKey = $this->deviceKey($scope, $ip);

        $seconds = 0;
        $strikeLevel = 0;

        if (RateLimiter::tooManyAttempts($ipKey, $maxAttempts)) {
            $seconds = max(1, RateLimiter::availableIn($ipKey));
            $strikeLevel = max(1, (int) Cache::get($this->deviceStrikeKey($scope, $ip), 1));
        }

        if ($sessionSeconds > $seconds) {
            $seconds = $sessionSeconds;
        }

        if ($sessionStrikeLevel > $strikeLevel) {
            $strikeLevel = $sessionStrikeLevel;
        }

        return [
            'seconds'      => $seconds,
            'strike_level' => $seconds > 0 ? max(1, $strikeLevel) : 0,
        ];
    }

    public function maxAttemptsFor(string $scope): int
    {
        return (int) $this->scopeConfig($scope)['max_attempts'];
    }

    protected function decayForStrike(int $baseDecay, int $strikes): int
    {
        if (!config('auth_security.throttle.progressive_enabled', true)) {
            return $baseDecay;
        }

        $multipliers = array_values((array) config('auth_security.throttle.progressive_multipliers', [1, 2, 4]));
        if ($multipliers === []) {
            return $baseDecay;
        }

        $index = min(max(0, $strikes), count($multipliers) - 1);
        $multiplier = max(1, (int) $multipliers[$index]);
        $maxLockout = (int) config('auth_security.throttle.max_lockout_seconds', 1800);

        return min($maxLockout, $baseDecay * $multiplier);
    }

    protected function scopeConfig(string $scope): array
    {
        return array_merge(
            ['max_attempts' => 5, 'decay_seconds' => 60],
            (array) config("auth_security.throttle.scopes.{$scope}", [])
        );
    }

    protected function deviceKey(string $scope, string $ip): string
    {
        return 'login_device|' . BlindIndex::value($ip) . '|' . $scope;
    }

    protected function accountKey(string $scope, ?string $identifier): ?string
    {
        if ($identifier === null || trim($identifier) === '') {
            return null;
        }

        $hash = str_contains($identifier, '@')
            ? BlindIndex::email($identifier)
            : BlindIndex::value($identifier);

        return 'login_acc|' . $hash . '|' . $scope;
    }

    protected function deviceStrikeKey(string $scope, string $ip): string
    {
        return 'login_strike_device|' . BlindIndex::value($ip) . '|' . $scope;
    }

    protected function accountStrikeKey(string $scope, string $identifier): string
    {
        $hash = str_contains($identifier, '@')
            ? BlindIndex::email($identifier)
            : BlindIndex::value($identifier);

        return 'login_strike_acc|' . $hash . '|' . $scope;
    }
}
