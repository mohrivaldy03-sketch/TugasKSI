<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use App\Services\TurnstileService;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Menambahkan header keamanan pada seluruh respons aplikasi.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        View::share('cspNonce', $nonce);

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=(), payment=(), usb=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($nonce));
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        // Form dan JavaScript aplikasi memakai token CSRF dari input tersembunyi
        // maupun meta tag. Cookie XSRF-TOKEN bawaan Laravel tidak digunakan,
        // sehingga dihapus agar tidak dapat dibaca oleh JavaScript.
        $response->headers->removeCookie('XSRF-TOKEN');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Respons redirect cukup berisi header Location tanpa body HTML agar
        // tidak memicu temuan "Big Redirect Detected" pada pemindaian ZAP.
        if ($response->isRedirection() && $response->headers->has('Location')) {
            $response->setContent('');
        }

        return $response;
    }

    private function contentSecurityPolicy(string $nonce): string
    {
        $turnstileActive = app(TurnstileService::class)->isActive();
        $turnstileOrigin = 'https://challenges.cloudflare.com';

        $policy = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'" . ($turnstileActive ? " {$turnstileOrigin}" : ''),
            "script-src-attr 'unsafe-inline'",
            "style-src 'self' 'nonce-{$nonce}'",
            "style-src-attr 'unsafe-inline'",
            "img-src 'self' data: blob: https://*.tile.openstreetmap.org https://api.qrserver.com",
            "font-src 'self' data:",
            "connect-src 'self'" . ($turnstileActive ? " {$turnstileOrigin}" : ''),
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ];

        if ($turnstileActive) {
            $policy[] = "frame-src {$turnstileOrigin}";
        }

        $policy[] = "frame-ancestors 'self'";

        return implode('; ', $policy);
    }
}
