<?php

namespace App\Models;

use App\Services\BlindIndex;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'terms_accepted_at',
        'terms_version',
        'terms_accepted_role',
        'terms_accepted_ip',
        'active_session_id',
        'active_session_ip',
        'active_session_user_agent',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'active_session_id',
        'email_hash',
        'phone_hash',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'email' => 'encrypted',
            'phone' => 'encrypted',
            'active_session_ip' => 'encrypted',
            'active_session_user_agent' => 'encrypted',
            'terms_accepted_ip' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->isDirty('email')) {
                $user->email_hash = BlindIndex::email($user->email);
            }

            if ($user->isDirty('phone')) {
                $user->phone_hash = BlindIndex::phone($user->phone);
            }
        });
    }

    public function hasTwoFactorEnabled(): bool
    {
        return !empty($this->two_factor_secret) && !is_null($this->two_factor_confirmed_at);
    }

    public function getRecoveryCodes(): array
    {
        if (empty($this->two_factor_recovery_codes)) {
            return [];
        }
        try {
            return json_decode(decrypt($this->two_factor_recovery_codes), true) ?? [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function replaceRecoveryCodes(array $codes): void
    {
        $this->update([
            'two_factor_recovery_codes' => encrypt(json_encode($codes)),
        ]);
    }

    public function useRecoveryCode(string $code): bool
    {
        $cleanCode = strtoupper(trim($code));
        $codes = $this->getRecoveryCodes();

        foreach ($codes as $index => $existingCode) {
            if (hash_equals($existingCode, $cleanCode)) {
                unset($codes[$index]);
                $this->replaceRecoveryCodes(array_values($codes));
                return true;
            }
        }

        return false;
    }

    public function isCitizen(): bool
    {
        return $this->role === 'citizen';
    }

    public function isOfficer(): bool
    {
        return in_array($this->role, ['officer', 'admin'], true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function timelines(): HasMany
    {
        return $this->hasMany(ReportTimeline::class, 'officer_id');
    }

    public function supports(): HasMany
    {
        return $this->hasMany(ReportSupport::class);
    }

    public function termsAcceptances(): HasMany
    {
        return $this->hasMany(TermsAcceptance::class);
    }

    /**
     * Check whether the user's current role requires Terms & Conditions acceptance.
     */
    public function requiresTermsAcceptance(): bool
    {
        return in_array($this->role, config('terms.required_roles', ['citizen', 'officer', 'admin']), true);
    }

    /**
     * Check whether the user has accepted the active Terms & Conditions version for their current role.
     */
    public function hasAcceptedCurrentTerms(): bool
    {
        if (!$this->requiresTermsAcceptance()) {
            return true;
        }

        $currentVersion = (string) config('terms.current_version', '1.0');

        return !is_null($this->terms_accepted_at)
            && $this->terms_version === $currentVersion
            && $this->terms_accepted_role === $this->role;
    }

    /**
     * Record Terms & Conditions acceptance on the user profile and in the audit history table.
     */
    public function acceptTerms(?string $ipAddress = null, ?string $userAgent = null): TermsAcceptance
    {
        $version = (string) config('terms.current_version', '1.0');
        $now = now();

        return DB::transaction(function () use ($version, $now, $ipAddress, $userAgent) {
            $this->update([
                'terms_accepted_at'   => $now,
                'terms_version'       => $version,
                'terms_accepted_role' => $this->role,
                'terms_accepted_ip'   => $ipAddress,
            ]);

            return $this->termsAcceptances()->create([
                'role'          => $this->role,
                'terms_version' => $version,
                'accepted_at'   => $now,
                'ip_address'    => $ipAddress,
                'user_agent'    => $userAgent,
            ]);
        });
    }

    /**
     * Default dashboard route name for the user's role.
     */
    public function defaultRouteName(): string
    {
        return match ($this->role) {
            'officer' => 'officer.index',
            'admin'   => 'admin.index',
            default   => 'home',
        };
    }

    /**
     * Record the user's single active session token and device metadata.
     */
    public function startSingleSession(string $sessionToken, ?string $ipAddress = null, ?string $userAgent = null): void
    {
        $this->forceFill([
            'active_session_id'         => $sessionToken,
            'active_session_ip'         => $ipAddress,
            'active_session_user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            'last_login_at'             => now(),
        ])->save();
    }

    /**
     * Clear the active session token only if it still belongs to the given session.
     */
    public function clearSingleSessionIfMatches(?string $sessionToken): void
    {
        if (empty($sessionToken) || empty($this->active_session_id)) {
            return;
        }

        if (hash_equals((string) $this->active_session_id, (string) $sessionToken)) {
            $this->forceFill([
                'active_session_id' => null,
            ])->save();
        }
    }

    /**
     * Determine whether the current session token has been superseded by another login.
     */
    public function hasActiveSessionMismatch(?string $sessionToken): bool
    {
        if (empty($this->active_session_id)) {
            return false;
        }

        if (empty($sessionToken)) {
            return true;
        }

        return !hash_equals((string) $this->active_session_id, (string) $sessionToken);
    }
}
