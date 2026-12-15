<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Services\ActivityLogger;

class TermsController extends Controller
{
    /**
     * Display the public Terms & Conditions document covering all 3 roles.
     */
    public function showPublicTerms()
    {
        $termsConfig = config('terms');

        return view('terms.public', compact('termsConfig'));
    }

    /**
     * Display the public Privacy Policy document.
     */
    public function showPrivacyPolicy()
    {
        $termsConfig = config('terms');

        return view('terms.privacy', compact('termsConfig'));
    }

    /**
     * Display the mandatory post-login Terms & Conditions consent gate.
     */
    public function showConsent()
    {
        $user = Auth::user();

        if (!$user->requiresTermsAcceptance() || $user->hasAcceptedCurrentTerms()) {
            return redirect()->route($user->defaultRouteName());
        }

        $termsConfig = config('terms');
        $roleTerms = $termsConfig['roles'][$user->role] ?? $termsConfig['roles']['citizen'];

        return view('terms.consent', compact('user', 'termsConfig', 'roleTerms'));
    }

    /**
     * Record the authenticated user's consent to the active Terms & Conditions.
     */
    public function acceptConsent(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'terms_agreement' => ['accepted'],
        ], [
            'terms_agreement.accepted' => 'Anda wajib mencentang kotak persetujuan Syarat & Ketentuan untuk melanjutkan akses sistem.',
        ]);

        $user->acceptTerms($request->ip(), $request->userAgent());

        app(ActivityLogger::class)->log('terms_accepted', 'Pengguna menyetujui Syarat & Ketentuan.', [
            'user'     => $user,
            'metadata' => [
                'source'  => 'consent_gate',
                'role'    => $user->role,
                'version' => config('terms.current_version', '1.0'),
            ],
        ]);

        $intended = $request->session()->pull('terms.intended_url');
        $consentUrl = route('terms.consent');

        if ($intended && filter_var($intended, FILTER_VALIDATE_URL) && Str::startsWith($intended, url('/')) && $intended !== $consentUrl) {
            return redirect()->to($intended)
                ->with('success', 'Persetujuan Syarat & Ketentuan berhasil dicatat dalam log audit keamanan.');
        }

        return redirect()->route($user->defaultRouteName())
            ->with('success', 'Persetujuan Syarat & Ketentuan berhasil dicatat dalam log audit keamanan.');
    }
}
