<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ActivityLogger
{
    /**
     * Record a security or session event without allowing logging failures to break the request.
     */
    public function log(string $event, string $description, array $options = []): ?ActivityLog
    {
        try {
            $request = $options['request'] ?? request();
            $user = $options['user'] ?? Auth::user();

            if (is_int($user) || is_string($user)) {
                $user = User::find($user);
            }

            if (!$user instanceof User) {
                $user = null;
            }

            $actorEmail = $options['actor_email'] ?? $user?->email;
            $actorName = $options['actor_name'] ?? $user?->name;
            $actorRole = $options['actor_role'] ?? $user?->role;
            $ipAddress = $options['ip_address'] ?? $request?->ip();
            $userAgent = $options['user_agent'] ?? $request?->userAgent();
            $metadata = $options['metadata'] ?? null;

            [$defaultCategory, $defaultSeverity] = $this->defaultsFor($event);

            return ActivityLog::create([
                'user_id'          => $user?->id,
                'actor_name'       => $actorName,
                'actor_email'      => $actorEmail,
                'actor_email_hash' => BlindIndex::email($actorEmail),
                'actor_role'       => $actorRole,
                'event'            => $event,
                'category'         => $options['category'] ?? $defaultCategory,
                'severity'         => $options['severity'] ?? $defaultSeverity,
                'description'      => $description,
                'ip_address'       => $ipAddress,
                'ip_hash'          => BlindIndex::value($ipAddress),
                'user_agent'       => $userAgent,
                'route'            => $request?->route()?->getName(),
                'method'           => $request?->method(),
                'metadata'         => is_array($metadata) ? $this->sanitizeMetadata($metadata) : null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal menulis activity log keamanan.', [
                'event' => $event,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    protected function defaultsFor(string $event): array
    {
        return match ($event) {
            'login_success'        => ['auth', 'info'],
            'login_failed'         => ['auth', 'warning'],
            'login_locked_out'     => ['auth', 'critical'],
            'logout'               => ['auth', 'info'],
            'session_replaced'     => ['session', 'warning'],
            'idle_timeout'         => ['session', 'info'],
            '2fa_challenge_issued' => ['security', 'info'],
            '2fa_setup_started'    => ['security', 'info'],
            '2fa_enabled'          => ['security', 'info'],
            '2fa_failed'           => ['security', 'warning'],
            '2fa_recovery_used'    => ['security', 'warning'],
            'otp_sent'             => ['auth', 'info'],
            'otp_resent'           => ['auth', 'info'],
            'otp_verified'         => ['auth', 'info'],
            'otp_failed'           => ['security', 'warning'],
            'otp_locked_out'       => ['security', 'critical'],
            'otp_send_failed'      => ['security', 'critical'],
            'captcha_failed'       => ['security', 'warning'],
            'terms_accepted'       => ['security', 'info'],
            'identity_unmasked'    => ['security', 'critical'],
            default                => ['security', 'info'],
        };
    }

    /**
     * Remove values that must never be stored in a log payload.
     */
    protected function sanitizeMetadata(array $metadata): array
    {
        foreach ($metadata as $key => $value) {
            if (preg_match('/password|passwd|token|secret|otp|recovery_code|authorization|cookie/i', (string) $key)) {
                unset($metadata[$key]);
                continue;
            }

            if (is_array($value)) {
                $metadata[$key] = $this->sanitizeMetadata($value);
            }
        }

        return $metadata;
    }
}
