<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionSecurity
{
    /**
     * Enforce single active session per account and server-side idle timeout.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();
        $sessionToken = $request->session()->get('active_session_token');

        // 1. Single Active Session: query latest active_session_id from DB so in-memory user is never stale.
        if (config('session_security.single_session_enabled', true)) {
            $latestSessionId = User::whereKey($user->id)->value('active_session_id');
            $user->active_session_id = $latestSessionId;

            if ($user->hasActiveSessionMismatch($sessionToken)) {
                app(ActivityLogger::class)->log('session_replaced', 'Sesi lama diakhiri karena akun login di browser atau perangkat lain.', [
                    'user'     => $user,
                    'metadata' => ['reason' => 'concurrent_login'],
                ]);

                return $this->terminateSession(
                    $request,
                    'concurrent_login',
                    'warning',
                    'Sesi Anda telah berakhir karena akun ini baru saja digunakan untuk masuk dari browser atau perangkat lain.'
                );
            }
        }

        // 2. Server-side Idle Timeout: if no activity beyond threshold, terminate & return home.
        $idleTimeout = (int) config('session_security.idle_timeout_seconds', 900);
        $lastActivity = $request->session()->get('last_activity_at');

        if ($idleTimeout > 0 && $lastActivity !== null && (now()->timestamp - (int) $lastActivity) >= $idleTimeout) {
            $user->clearSingleSessionIfMatches($sessionToken);

            app(ActivityLogger::class)->log('idle_timeout', 'Sesi berakhir otomatis karena melewati batas idle.', [
                'user'     => $user,
                'metadata' => ['reason' => 'idle_timeout', 'timeout_seconds' => $idleTimeout],
            ]);

            return $this->terminateSession(
                $request,
                'idle_timeout',
                'info',
                'Sesi Anda telah berakhir secara otomatis karena layar diam tanpa aktivitas. Anda telah dikembalikan ke halaman awal.'
            );
        }

        // 3. Refresh activity timestamp on real user requests (not passive status polling).
        if (!$request->routeIs('session.status')) {
            $request->session()->put('last_activity_at', now()->timestamp);
        }

        return $next($request);
    }

    /**
     * Invalidate the current session and return a redirect or 401 JSON payload.
     */
    protected function terminateSession(Request $request, string $reason, string $flashType, string $message): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash($flashType, $message);

        if ($request->expectsJson()) {
            return response()->json([
                'authenticated' => false,
                'reason'        => $reason,
                'message'       => $message,
                'redirect'      => route('home'),
            ], 401);
        }

        return redirect()->route('home');
    }
}
