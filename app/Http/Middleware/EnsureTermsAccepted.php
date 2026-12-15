<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTermsAccepted
{
    /**
     * Ensure authenticated users in required roles have accepted the active Terms & Conditions.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return $next($request);
        }

        if ($request->routeIs('terms.*', 'privacy.*', 'logout')) {
            return $next($request);
        }

        $user = Auth::user();

        if ($user->requiresTermsAcceptance() && !$user->hasAcceptedCurrentTerms()) {
            if ($request->isMethod('get')) {
                $request->session()->put('terms.intended_url', $request->fullUrl());
            }

            return redirect()->route('terms.consent')
                ->with('warning', 'Diperlukan Persetujuan Keamanan: Silakan tinjau dan setujui Syarat & Ketentuan terbaru sebelum melanjutkan.');
        }

        return $next($request);
    }
}
