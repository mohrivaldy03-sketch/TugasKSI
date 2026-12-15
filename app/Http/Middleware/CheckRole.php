<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            // Arahkan ke pintu masuk yang sesuai dengan otorisasi area yang dituju
            if (in_array('admin', $roles, true) && !in_array('officer', $roles, true) && !in_array('citizen', $roles, true)) {
                return redirect()->route('admin.login')->with('warning', 'Akses Otoritas Diperlukan. Silakan masuk melalui Portal Administrator.');
            }

            if (in_array('officer', $roles, true) && !in_array('citizen', $roles, true)) {
                return redirect()->route('officer.login')->with('warning', 'Silakan masuk melalui Portal Khusus Petugas Lapangan.');
            }

            return redirect()->route('login')->with('warning', 'Silakan masuk ke akun warga Anda terlebih dahulu untuk mengakses layanan ini.');
        }

        $user = Auth::user();

        if (!in_array($user->role, $roles, true)) {
            abort(403, 'Akses ditolak. Akun Anda tidak memiliki hak otorisasi untuk mengakses area khusus ini.');
        }

        return $next($request);
    }
}
