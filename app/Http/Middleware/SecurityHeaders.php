<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Menambahkan header keamanan pada seluruh respons aplikasi.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=(), payment=(), usb=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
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

    private function contentSecurityPolicy(): string
    {
        $policy = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https://*.tile.openstreetmap.org https://api.qrserver.com",
            "font-src 'self' data:",
            "connect-src 'self'",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ];

        return implode('; ', $policy);
    }
}
