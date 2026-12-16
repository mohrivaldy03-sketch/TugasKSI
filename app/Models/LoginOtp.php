<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginOtp extends Model
{
    protected $fillable = [
        'user_id',
        'email_hash',
        'purpose',
        'code_hash',
        'attempts',
        'max_attempts',
        'resend_count',
        'last_sent_at',
        'expires_at',
        'consumed_at',
        'ip_hash',
    ];

    protected $hidden = [
        'code_hash',
        'email_hash',
        'ip_hash',
    ];

    protected function casts(): array
    {
        return [
            'attempts'     => 'integer',
            'max_attempts' => 'integer',
            'resend_count' => 'integer',
            'last_sent_at' => 'datetime',
            'expires_at'   => 'datetime',
            'consumed_at'  => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }

    public function isExhausted(): bool
    {
        return $this->attempts >= $this->max_attempts;
    }

    public function remainingAttempts(): int
    {
        return max(0, $this->max_attempts - $this->attempts);
    }

    public function expiresInSeconds(): int
    {
        if ($this->expires_at === null || $this->expires_at->isPast()) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }

    public function resendAvailableIn(int $cooldownSeconds): int
    {
        if ($this->last_sent_at === null) {
            return 0;
        }

        $nextAllowedAt = $this->last_sent_at->copy()->addSeconds($cooldownSeconds);

        if ($nextAllowedAt->isPast()) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($nextAllowedAt, false));
    }
}
