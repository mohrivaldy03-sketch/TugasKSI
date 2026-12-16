<?php

namespace App\Http\Controllers;

use App\Exceptions\OtpDeliveryException;
use App\Models\LoginOtp;
use App\Models\User;
use App\Rules\Turnstile;
use App\Services\ActivityLogger;
use App\Services\BlindIndex;
use App\Services\EmailOtpService;
use App\Services\LoginThrottleService;
use App\Services\TurnstileService;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /* =========================================================================
     * PINTU 1: WARGA / PELAPOR UMUM (/login)
     * ========================================================================= */

    public function showLogin(Request $request, LoginThrottleService $throttle)
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        $redirect = $request->query('redirect', route('home'));
        $lockout = $throttle->getDeviceLockout(
            'citizen',
            (string) $request->ip(),
            (int) session('lockout_seconds', 0),
            (int) session('lockout_strike_level', 0),
        );
        $lockoutSeconds = $lockout['seconds'];
        $lockoutStrikeLevel = $lockout['strike_level'];

        return view('auth.login', compact('redirect', 'lockoutSeconds', 'lockoutStrikeLevel'));
    }

    public function login(Request $request, LoginThrottleService $throttle, EmailOtpService $otpService)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
            TurnstileService::RESPONSE_FIELD => [new Turnstile('login_citizen')],
        ], [
            'email.required'    => 'Alamat email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $ip = (string) $request->ip();

        // 1. Cek proteksi brute-force rate limiting perangkat (IP) dan akun (Progressive Lockout)
        $lockout = $throttle->checkLockout('citizen', $ip, $credentials['email']);
        if ($lockout['locked']) {
            $seconds = $lockout['retry_after'];
            $maxAttempts = $lockout['max_attempts'];
            $scope = $lockout['scope'];

            $this->logSecurityEvent('login_locked_out', 'Login Portal Warga ditolak karena batas percobaan tercapai.', [
                'actor_email' => $credentials['email'],
                'metadata'    => [
                    'portal'       => 'citizen',
                    'scope'        => $scope,
                    'retry_after'  => $seconds,
                    'strike_level' => $lockout['strike_level'],
                ],
            ]);

            $message = $scope === 'device'
                ? "Perangkat Anda telah melampaui {$maxAttempts}x batas percobaan masuk. Akses login dari perangkat ini dikunci sementara selama {$seconds} detik."
                : "Akun ini telah melampaui batas percobaan masuk. Akses ditangguhkan sementara selama {$seconds} detik demi keamanan sistem.";

            return back()->withErrors([
                'email' => $message,
            ])->with('lockout_seconds', $seconds)
              ->with('lockout_strike_level', $lockout['strike_level'])
              ->onlyInput('email');
        }

        $user = $this->verifyCredentials($credentials['email'], $credentials['password']);

        if ($user) {
            // Enforce Segregation of Access: Portal ini khusus role warga (citizen)
            if ($user->role !== 'citizen') {
                $failure = $throttle->recordFailure('citizen', $ip, $credentials['email']);

                $this->logSecurityEvent('login_failed', 'Login Portal Warga ditolak karena akun mencoba masuk melalui portal yang salah.', [
                    'user'     => $user,
                    'metadata' => [
                        'portal'      => 'citizen',
                        'reason'      => 'wrong_portal',
                        'actual_role' => $user->role,
                        'remaining'   => $failure['remaining'],
                    ],
                ]);

                if ($failure['locked']) {
                    $seconds = $failure['retry_after'];
                    $this->logSecurityEvent('login_locked_out', 'Login Portal Warga dikunci setelah percobaan salah portal berulang.', [
                        'user'     => $user,
                        'metadata' => [
                            'portal'       => 'citizen',
                            'scope'        => $failure['scope'],
                            'retry_after'  => $seconds,
                            'strike_level' => $failure['strike_level'],
                        ],
                    ]);

                    return back()->withErrors([
                        'email' => "Batas percobaan salah telah tercapai! Akses login dari perangkat ini dikunci sementara selama {$seconds} detik.",
                    ])->with('lockout_seconds', $seconds)
                      ->with('lockout_strike_level', $failure['strike_level'])
                      ->onlyInput('email');
                }

                $targetPortal = $user->role === 'admin' ? 'Portal Administrator Sistem' : 'Portal Petugas Lapangan';
                $targetUrl    = $user->role === 'admin' ? route('admin.login') : route('officer.login');

                return back()->withErrors([
                    'email' => "Akses Ditolak: Akun Anda tidak diperbolehkan masuk melalui Portal Warga. Berdasarkan prinsip pemisahan akses keamanan, silakan masuk melalui {$targetPortal}. (Sisa kesempatan: {$failure['remaining']}x).",
                ])->with('redirect_portal', [
                    'name' => $targetPortal,
                    'url'  => $targetUrl,
                ])->onlyInput('email');
            }

            // Bersihkan riwayat rate limiting & eskalasi strike jika kredensial cocok
            $throttle->clear('citizen', $ip, $credentials['email']);

            $intended = $request->session()->pull('url.intended');
            $redirect = $request->input('redirect');
            $candidate = $intended ?: $redirect;
            $targetUrl = ($candidate && $candidate !== route('home') && filter_var($candidate, FILTER_VALIDATE_URL) && Str::startsWith($candidate, url('/')))
                ? $candidate
                : route('home');

            // Lapisan Keamanan Kedua: Verifikasi OTP 6-digit via Email (Gmail)
            if ($otpService->isLoginOtpEnabledFor('citizen')) {
                return $this->initiateLoginOtpChallenge(
                    request: $request,
                    otpService: $otpService,
                    user: $user,
                    portal: 'citizen',
                    purpose: EmailOtpService::PURPOSE_LOGIN_CITIZEN,
                    targetUrl: $targetUrl,
                    remember: $request->boolean('remember'),
                );
            }

            Auth::login($user, $request->boolean('remember'));
            $this->establishUserSession($request, $user);
            $this->logSecurityEvent('login_success', 'Login berhasil pada Portal Warga.', [
                'user'     => $user,
                'metadata' => ['portal' => 'citizen'],
            ]);

            $flashMessage = ($targetUrl !== route('home'))
                ? "Selamat datang kembali, {$user->name}. Anda telah berhasil masuk."
                : "Selamat datang kembali, {$user->name}. Anda telah berhasil masuk ke Portal Warga.";

            return $this->completeAuthenticatedRedirect($request, $user, $targetUrl, 'success', $flashMessage);
        }

        // Catat kegagalan login (Progressive Lockout)
        $failure = $throttle->recordFailure('citizen', $ip, $credentials['email']);

        $this->logSecurityEvent('login_failed', 'Percobaan login gagal pada Portal Warga.', [
            'actor_email' => $credentials['email'],
            'metadata'    => [
                'portal'    => 'citizen',
                'reason'    => 'invalid_credentials',
                'remaining' => $failure['remaining'],
            ],
        ]);

        if ($failure['locked']) {
            $seconds = $failure['retry_after'];
            $this->logSecurityEvent('login_locked_out', 'Login Portal Warga dikunci setelah batas percobaan tercapai.', [
                'actor_email' => $credentials['email'],
                'metadata'    => [
                    'portal'       => 'citizen',
                    'scope'        => $failure['scope'],
                    'retry_after'  => $seconds,
                    'strike_level' => $failure['strike_level'],
                ],
            ]);

            $levelNote = $failure['strike_level'] > 1
                ? " (Eskalasi Penguncian Tahap {$failure['strike_level']})"
                : '';

            return back()->withErrors([
                'email' => "Batas {$failure['max_attempts']}x percobaan salah telah tercapai! Akses login dikunci sementara selama {$seconds} detik{$levelNote}.",
            ])->with('lockout_seconds', $seconds)
              ->with('lockout_strike_level', $failure['strike_level'])
              ->onlyInput('email');
        }

        return back()->withErrors([
            'email' => "Kombinasi alamat email atau kata sandi warga tidak cocok. (Sisa kesempatan: {$failure['remaining']}x).",
        ])->onlyInput('email');
    }

    /* =========================================================================
     * PINTU 2: PETUGAS LAPANGAN EKSEKUSI (/petugas/login)
     * ========================================================================= */

    public function showOfficerLogin(Request $request, LoginThrottleService $throttle)
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        $lockout = $throttle->getDeviceLockout(
            'officer',
            (string) $request->ip(),
            (int) session('lockout_seconds', 0),
            (int) session('lockout_strike_level', 0),
        );
        $lockoutSeconds = $lockout['seconds'];
        $lockoutStrikeLevel = $lockout['strike_level'];

        return view('auth.officer_login', compact('lockoutSeconds', 'lockoutStrikeLevel'));
    }

    public function officerLogin(Request $request, LoginThrottleService $throttle, EmailOtpService $otpService)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
            TurnstileService::RESPONSE_FIELD => [new Turnstile('login_officer')],
        ], [
            'email.required'    => 'Email kedinasan petugas wajib diisi.',
            'email.email'       => 'Format email kedinasan tidak valid.',
            'password.required' => 'Kata sandi petugas wajib diisi.',
        ]);

        $ip = (string) $request->ip();

        $lockout = $throttle->checkLockout('officer', $ip, $credentials['email']);
        if ($lockout['locked']) {
            $seconds = $lockout['retry_after'];
            $maxAttempts = $lockout['max_attempts'];
            $scope = $lockout['scope'];

            $this->logSecurityEvent('login_locked_out', 'Login Portal Petugas ditolak karena batas percobaan tercapai.', [
                'actor_email' => $credentials['email'],
                'metadata'    => [
                    'portal'       => 'officer',
                    'scope'        => $scope,
                    'retry_after'  => $seconds,
                    'strike_level' => $lockout['strike_level'],
                ],
            ]);

            $message = $scope === 'device'
                ? "Perangkat Anda telah melampaui {$maxAttempts}x percobaan login petugas. Akses dari perangkat ini dikunci sementara selama {$seconds} detik."
                : "Batas percobaan login petugas untuk akun ini terlampaui. Akses ditangguhkan sementara selama {$seconds} detik.";

            return back()->withErrors([
                'email' => $message,
            ])->with('lockout_seconds', $seconds)
              ->with('lockout_strike_level', $lockout['strike_level'])
              ->onlyInput('email');
        }

        $user = $this->verifyCredentials($credentials['email'], $credentials['password']);

        if ($user) {
            // Ketat: Portal Petugas hanya menerima role 'officer'.
            // Akun 'admin' wajib masuk melalui Portal Administrator agar 2FA Google Authenticator tidak terlewati.
            if ($user->role !== 'officer') {
                $failure = $throttle->recordFailure('officer', $ip, $credentials['email']);

                $this->logSecurityEvent('login_failed', 'Login Portal Petugas ditolak karena akun bukan petugas operasional.', [
                    'user'     => $user,
                    'metadata' => [
                        'portal'      => 'officer',
                        'reason'      => 'wrong_portal',
                        'actual_role' => $user->role,
                        'remaining'   => $failure['remaining'],
                    ],
                ]);

                if ($failure['locked']) {
                    $seconds = $failure['retry_after'];
                    $this->logSecurityEvent('login_locked_out', 'Login Portal Petugas dikunci setelah percobaan salah portal berulang.', [
                        'user'     => $user,
                        'metadata' => [
                            'portal'       => 'officer',
                            'scope'        => $failure['scope'],
                            'retry_after'  => $seconds,
                            'strike_level' => $failure['strike_level'],
                        ],
                    ]);

                    return back()->withErrors([
                        'email' => "Batas percobaan salah petugas telah tercapai! Akses dikunci sementara selama {$seconds} detik.",
                    ])->with('lockout_seconds', $seconds)
                      ->with('lockout_strike_level', $failure['strike_level'])
                      ->onlyInput('email');
                }

                if ($user->role === 'admin') {
                    return back()->withErrors([
                        'email' => "Akses Ditolak: Akun Administrator wajib masuk melalui Portal Administrator dengan verifikasi Google Authenticator (2FA). (Sisa kesempatan: {$failure['remaining']}x).",
                    ])->with('redirect_portal', [
                        'name' => 'Portal Administrator Sistem',
                        'url'  => route('admin.login'),
                    ])->onlyInput('email');
                }

                return back()->withErrors([
                    'email' => "Akses Ditolak: Akun Warga Pelapor tidak diizinkan masuk melalui Portal Operasional Petugas. (Sisa kesempatan: {$failure['remaining']}x).",
                ])->with('redirect_portal', [
                    'name' => 'Portal Masuk Warga',
                    'url'  => route('login'),
                ])->onlyInput('email');
            }

            $throttle->clear('officer', $ip, $credentials['email']);

            // Lapisan Keamanan Kedua: Verifikasi OTP 6-digit via Email (Gmail)
            if ($otpService->isLoginOtpEnabledFor('officer')) {
                return $this->initiateLoginOtpChallenge(
                    request: $request,
                    otpService: $otpService,
                    user: $user,
                    portal: 'officer',
                    purpose: EmailOtpService::PURPOSE_LOGIN_OFFICER,
                    targetUrl: route('officer.index'),
                    remember: $request->boolean('remember'),
                );
            }

            Auth::login($user, $request->boolean('remember'));
            $this->establishUserSession($request, $user);
            $this->logSecurityEvent('login_success', 'Login berhasil pada Portal Petugas.', [
                'user'     => $user,
                'metadata' => ['portal' => 'officer'],
            ]);

            return $this->completeAuthenticatedRedirect(
                $request,
                $user,
                route('officer.index'),
                'success',
                "Selamat bertugas, {$user->name}. Ruang Operasi Penanganan Lapangan siap digunakan."
            );
        }

        $failure = $throttle->recordFailure('officer', $ip, $credentials['email']);

        $this->logSecurityEvent('login_failed', 'Percobaan login gagal pada Portal Petugas.', [
            'actor_email' => $credentials['email'],
            'metadata'    => [
                'portal'    => 'officer',
                'reason'    => 'invalid_credentials',
                'remaining' => $failure['remaining'],
            ],
        ]);

        if ($failure['locked']) {
            $seconds = $failure['retry_after'];
            $this->logSecurityEvent('login_locked_out', 'Login Portal Petugas dikunci setelah batas percobaan tercapai.', [
                'actor_email' => $credentials['email'],
                'metadata'    => [
                    'portal'       => 'officer',
                    'scope'        => $failure['scope'],
                    'retry_after'  => $seconds,
                    'strike_level' => $failure['strike_level'],
                ],
            ]);

            $levelNote = $failure['strike_level'] > 1
                ? " (Eskalasi Penguncian Tahap {$failure['strike_level']})"
                : '';

            return back()->withErrors([
                'email' => "Batas {$failure['max_attempts']}x percobaan salah petugas telah tercapai! Akses dikunci sementara selama {$seconds} detik{$levelNote}.",
            ])->with('lockout_seconds', $seconds)
              ->with('lockout_strike_level', $failure['strike_level'])
              ->onlyInput('email');
        }

        return back()->withErrors([
            'email' => "Kredensial petugas tidak terdaftar atau kata sandi salah. (Sisa kesempatan: {$failure['remaining']}x).",
        ])->onlyInput('email');
    }

    /* =========================================================================
     * PINTU 3: ADMINISTRATOR SISTEM / PRIVILEGED ACCESS (/admin-auth/login)
     * ========================================================================= */

    public function showAdminLogin(Request $request)
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        $lockoutSeconds = $this->getLockoutSeconds($request, 'admin', 3);
        return view('auth.admin_login', compact('lockoutSeconds'));
    }

    public function adminLogin(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
            TurnstileService::RESPONSE_FIELD => [new Turnstile('login_admin')],
        ], [
            'email.required'    => 'Akun administrator wajib diisi.',
            'password.required' => 'Kata sandi keamanan wajib diisi.',
        ]);

        $maxAttempts = 3;    // Sangat ketat untuk Tier 1 Privileged Access
        $decaySeconds = 300; // 5 Menit Cooldown
        $ipKey = 'login_device|' . BlindIndex::value($request->ip()) . '|admin';
        $accKey = 'login_acc|' . BlindIndex::email($credentials['email']) . '|admin';

        if (RateLimiter::tooManyAttempts($ipKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($ipKey);
            $this->logSecurityEvent('login_locked_out', 'Login Portal Administrator ditolak karena batas percobaan perangkat tercapai.', [
                'actor_email' => $credentials['email'],
                'metadata'    => ['portal' => 'admin', 'scope' => 'device', 'retry_after' => $seconds],
            ]);
            return back()->withErrors([
                'email' => "PERINGATAN KEAMANAN: Perangkat Anda telah 3x gagal masuk portal administrator. Portal dibekukan sementara selama {$seconds} detik.",
            ])->with('lockout_seconds', $seconds)->onlyInput('email');
        }

        if (RateLimiter::tooManyAttempts($accKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($accKey);
            $this->logSecurityEvent('login_locked_out', 'Login Portal Administrator ditolak karena batas percobaan akun tercapai.', [
                'actor_email' => $credentials['email'],
                'metadata'    => ['portal' => 'admin', 'scope' => 'account', 'retry_after' => $seconds],
            ]);
            return back()->withErrors([
                'email' => "PERINGATAN KEAMANAN: Akun administrator ini telah dibekukan sementara selama {$seconds} detik.",
            ])->with('lockout_seconds', $seconds)->onlyInput('email');
        }

        $user = User::where('email_hash', BlindIndex::email($credentials['email']))->first();

        if ($user && Hash::check($credentials['password'], $user->password)) {
            if ($user->role !== 'admin') {
                $this->logSecurityEvent('login_failed', 'Login Portal Administrator ditolak karena akun bukan administrator.', [
                    'user'     => $user,
                    'metadata' => ['portal' => 'admin', 'reason' => 'wrong_portal', 'actual_role' => $user->role],
                ]);

                return back()->withErrors([
                    'email' => 'Peringatan Keamanan: Akses Ditolak. Anda tidak memiliki wewenang Tier-1 Administrator Sistem.',
                ])->onlyInput('email');
            }

            RateLimiter::clear($ipKey);
            RateLimiter::clear($accKey);

            // Periksa apakah Admin telah mengonfigurasi Two-Factor Authentication (2FA)
            if ($user->hasTwoFactorEnabled()) {
                $request->session()->put('2fa:admin:id', $user->id);
                $request->session()->put('2fa:admin:remember', $request->boolean('remember'));

                $this->logSecurityEvent('2fa_challenge_issued', 'Kata sandi administrator terverifikasi; tantangan 2FA diterbitkan.', [
                    'user'     => $user,
                    'metadata' => ['portal' => 'admin'],
                ]);

                return redirect()->route('admin.2fa.challenge')
                    ->with('info', 'Faktor 1 (Kata Sandi) Berhasil. Silakan masukkan 6 Digit Kode Otentikasi (Google Authenticator) Anda.');
            }

            // Jika belum pernah aktivasi 2FA -> Wajibkan Setup 2FA Pertama Kali
            $request->session()->put('2fa:admin:setup_id', $user->id);
            $request->session()->put('2fa:admin:remember', $request->boolean('remember'));

            return redirect()->route('admin.2fa.setup')
                ->with('warning', 'Pemberitahuan Keamanan: Akun Administrator wajib mengonfigurasi Two-Factor Authentication (2FA). Silakan pindai QR Code berikut.');
        }

        RateLimiter::hit($ipKey, $decaySeconds);
        RateLimiter::hit($accKey, $decaySeconds);
        $remaining = RateLimiter::remaining($ipKey, $maxAttempts);

        $this->logSecurityEvent('login_failed', 'Percobaan login gagal pada Portal Administrator.', [
            'actor_email' => $credentials['email'],
            'metadata'    => ['portal' => 'admin', 'reason' => 'invalid_credentials', 'remaining' => max(0, $remaining)],
        ]);

        if ($remaining <= 0) {
            $seconds = RateLimiter::availableIn($ipKey);
            $this->logSecurityEvent('login_locked_out', 'Login Portal Administrator dikunci setelah batas percobaan tercapai.', [
                'actor_email' => $credentials['email'],
                'metadata'    => ['portal' => 'admin', 'scope' => 'device', 'retry_after' => $seconds],
            ]);
            return back()->withErrors([
                'email' => "PERINGATAN KEAMANAN: 3x kegagalan berturut-turut terdeteksi! Portal Administrator dikunci selama {$seconds} detik.",
            ])->with('lockout_seconds', $seconds)->onlyInput('email');
        }

        return back()->withErrors([
            'email' => "Kredensial Administrator tidak sah. Percobaan login dicatat dalam log keamanan. (Sisa kesempatan: {$remaining}x).",
        ])->onlyInput('email');
    }

    /* =========================================================================
     * PINTU 3B: TWO-FACTOR AUTHENTICATION (2FA - TOTP) KHUSUS ADMINISTRATOR
     * ========================================================================= */

    public function showTwoFactorSetup(Request $request, TwoFactorService $twoFactorService)
    {
        $userId = $request->session()->get('2fa:admin:setup_id');
        if (!$userId) {
            return redirect()->route('admin.login')->with('warning', 'Sesi inisialisasi 2FA telah berakhir. Silakan masuk kembali.');
        }

        $user = User::findOrFail($userId);
        if ($user->hasTwoFactorEnabled()) {
            $request->session()->forget('2fa:admin:setup_id');
            $request->session()->put('2fa:admin:id', $user->id);
            return redirect()->route('admin.2fa.challenge');
        }

        if (!$request->session()->has('2fa:setup:secret')) {
            $secret = $twoFactorService->generateSecretKey();
            $recoveryCodes = $twoFactorService->generateRecoveryCodes();

            $request->session()->put('2fa:setup:secret', $secret);
            $request->session()->put('2fa:setup:recovery_codes', $recoveryCodes);

            $this->logSecurityEvent('2fa_setup_started', 'Administrator memulai konfigurasi 2FA.', [
                'user'     => $user,
                'metadata' => ['portal' => 'admin'],
            ]);
        } else {
            $secret = $request->session()->get('2fa:setup:secret');
            $recoveryCodes = $request->session()->get('2fa:setup:recovery_codes');
        }

        $appName = config('app.name', 'Lapor Lingkungan');
        $qrCodeUrl = $twoFactorService->getQrCodeUrl($appName, $user->email, $secret);

        return view('auth.two_factor_setup', compact('user', 'secret', 'recoveryCodes', 'qrCodeUrl'));
    }

    public function confirmTwoFactorSetup(Request $request, TwoFactorService $twoFactorService)
    {
        $userId = $request->session()->get('2fa:admin:setup_id');
        $secret = $request->session()->get('2fa:setup:secret');
        $recoveryCodes = $request->session()->get('2fa:setup:recovery_codes');

        if (!$userId || !$secret || !$recoveryCodes) {
            return redirect()->route('admin.login')->with('error', 'Sesi kadaluarsa. Silakan masuk kembali.');
        }

        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ], [
            'code.required' => 'Kode OTP 6-digit wajib diisi.',
            'code.size'     => 'Kode OTP harus tepat berjumlah 6 digit angka.',
        ]);

        $user = User::findOrFail($userId);

        if (!$twoFactorService->verify($secret, $request->input('code'))) {
            $this->logSecurityEvent('2fa_failed', 'Verifikasi kode 2FA gagal saat aktivasi administrator.', [
                'user'     => $user,
                'metadata' => ['portal' => 'admin', 'reason' => 'setup_invalid_code'],
            ]);

            return back()->withErrors([
                'code' => 'Kode OTP 6-digit tidak cocok atau telah kedaluwarsa. Pastikan jam pada perangkat Anda akurat.',
            ])->onlyInput('code');
        }

        // Simpan konfigurasi 2FA terenkripsi
        $user->update([
            'two_factor_secret'         => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode($recoveryCodes)),
            'two_factor_confirmed_at'   => now(),
        ]);

        $this->logSecurityEvent('2fa_enabled', 'Two-Factor Authentication berhasil diaktifkan untuk administrator.', [
            'user'     => $user,
            'metadata' => ['portal' => 'admin'],
        ]);

        $remember = $request->session()->get('2fa:admin:remember', false);

        $request->session()->forget(['2fa:admin:setup_id', '2fa:setup:secret', '2fa:setup:recovery_codes', '2fa:admin:remember']);

        Auth::login($user, $remember);
        $this->establishUserSession($request, $user);
        $this->logSecurityEvent('login_success', 'Login administrator berhasil setelah aktivasi 2FA.', [
            'user'     => $user,
            'metadata' => ['portal' => 'admin', 'method' => '2fa_setup'],
        ]);

        return $this->completeAuthenticatedRedirect(
            $request,
            $user,
            route('admin.index'),
            'success',
            "Two-Factor Authentication (2FA) Berhasil Diaktifkan! Selamat datang di Panel Administrator Utama, {$user->name}."
        );
    }

    public function showTwoFactorChallenge(Request $request)
    {
        $userId = $request->session()->get('2fa:admin:id');
        if (!$userId) {
            return redirect()->route('admin.login')->with('warning', 'Silakan masukkan kredensial administrator terlebih dahulu.');
        }

        $user = User::findOrFail($userId);
        $lockoutSeconds = $this->getTwoFactorLockoutSeconds($request, $user->id, 5);

        return view('auth.two_factor_challenge', compact('user', 'lockoutSeconds'));
    }

    public function verifyTwoFactor(Request $request, TwoFactorService $twoFactorService)
    {
        $userId = $request->session()->get('2fa:admin:id');
        if (!$userId) {
            return redirect()->route('admin.login')->with('warning', 'Sesi tantangan 2FA telah berakhir. Silakan login kembali.');
        }

        $user = User::findOrFail($userId);

        $maxAttempts = 5;
        $decaySeconds = 180; // 3 Menit
        $ipKey = '2fa_device|' . BlindIndex::value($request->ip()) . '|' . $user->id;

        if (RateLimiter::tooManyAttempts($ipKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($ipKey);
            $this->logSecurityEvent('login_locked_out', 'Verifikasi 2FA administrator dibekukan karena terlalu banyak percobaan.', [
                'user'     => $user,
                'metadata' => ['portal' => 'admin', 'scope' => '2fa', 'retry_after' => $seconds],
            ]);
            return back()->withErrors([
                'code' => "Terlalu banyak percobaan kode 2FA yang salah. Verifikasi dibekukan sementara selama {$seconds} detik.",
            ])->with('lockout_seconds', $seconds);
        }

        $request->validate([
            'code' => ['required', 'string'],
        ], [
            'code.required' => 'Kode OTP 6-digit wajib diisi.',
        ]);

        $code = trim($request->input('code'));

        try {
            $secret = decrypt($user->two_factor_secret);
        } catch (\Throwable $e) {
            return redirect()->route('admin.login')->with('error', 'Kunci 2FA bermasalah. Silakan hubungi pemulihan sistem.');
        }

        // Proteksi Anti-Replay Attack: Token tidak boleh digunakan ulang dalam jendela 60 detik
        $replayKey = "2fa_used:{$user->id}:{$code}";
        if (cache()->has($replayKey)) {
            $this->logSecurityEvent('2fa_failed', 'Kode 2FA ditolak karena terdeteksi percobaan penggunaan ulang.', [
                'user'     => $user,
                'metadata' => ['portal' => 'admin', 'reason' => 'replay'],
            ]);

            return back()->withErrors([
                'code' => 'Kode OTP ini baru saja digunakan. Tunggu hingga kode berikutnya muncul di aplikasi Anda (tiap 30 detik).',
            ]);
        }

        if (!$twoFactorService->verify($secret, $code)) {
            RateLimiter::hit($ipKey, $decaySeconds);
            $remaining = RateLimiter::remaining($ipKey, $maxAttempts);

            $this->logSecurityEvent('2fa_failed', 'Kode 2FA administrator tidak valid.', [
                'user'     => $user,
                'metadata' => ['portal' => 'admin', 'reason' => 'invalid_code', 'remaining' => max(0, $remaining)],
            ]);

            if ($remaining <= 0) {
                $seconds = RateLimiter::availableIn($ipKey);
                $this->logSecurityEvent('login_locked_out', 'Verifikasi 2FA administrator dikunci setelah batas percobaan tercapai.', [
                    'user'     => $user,
                    'metadata' => ['portal' => 'admin', 'scope' => '2fa', 'retry_after' => $seconds],
                ]);
                return back()->withErrors([
                    'code' => "Batas 5x kesalahan kode OTP tercapai. Akses 2FA dibekukan selama {$seconds} detik demi keamanan sistem.",
                ])->with('lockout_seconds', $seconds);
            }

            return back()->withErrors([
                'code' => "Kode otentikasi salah atau kadaluarsa. (Sisa kesempatan: {$remaining}x).",
            ]);
        }

        // Sukses verifikasi 2FA
        RateLimiter::clear($ipKey);
        cache()->put($replayKey, true, now()->addSeconds(60));

        $remember = $request->session()->get('2fa:admin:remember', false);
        $request->session()->forget(['2fa:admin:id', '2fa:admin:remember']);

        Auth::login($user, $remember);
        $this->establishUserSession($request, $user);
        $this->logSecurityEvent('login_success', 'Login administrator berhasil setelah verifikasi 2FA.', [
            'user'     => $user,
            'metadata' => ['portal' => 'admin', 'method' => 'totp'],
        ]);

        return $this->completeAuthenticatedRedirect(
            $request,
            $user,
            route('admin.index'),
            'success',
            "Autentikasi 2 Faktor Terverifikasi: Selamat datang kembali di Panel Administrator, {$user->name}."
        );
    }

    public function verifyTwoFactorRecovery(Request $request)
    {
        $userId = $request->session()->get('2fa:admin:id');
        if (!$userId) {
            return redirect()->route('admin.login')->with('warning', 'Sesi verifikasi 2FA telah berakhir. Silakan login kembali.');
        }

        $user = User::findOrFail($userId);

        $maxAttempts = 3;
        $decaySeconds = 300;
        $ipKey = '2fa_recovery|' . BlindIndex::value($request->ip()) . '|' . $user->id;

        if (RateLimiter::tooManyAttempts($ipKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($ipKey);
            $this->logSecurityEvent('login_locked_out', 'Verifikasi kode pemulihan 2FA dibekukan karena terlalu banyak percobaan.', [
                'user'     => $user,
                'metadata' => ['portal' => 'admin', 'scope' => '2fa_recovery', 'retry_after' => $seconds],
            ]);
            return back()->withErrors([
                'recovery_code' => "Batas percobaan kode pemulihan terlampaui. Dibekukan sementara selama {$seconds} detik.",
            ])->with('lockout_seconds', $seconds);
        }

        $request->validate([
            'recovery_code' => ['required', 'string'],
        ], [
            'recovery_code.required' => 'Kode pemulihan darurat wajib diisi.',
        ]);

        $recoveryCode = trim($request->input('recovery_code'));

        if (!$user->useRecoveryCode($recoveryCode)) {
            RateLimiter::hit($ipKey, $decaySeconds);
            $remaining = RateLimiter::remaining($ipKey, $maxAttempts);

            $this->logSecurityEvent('2fa_failed', 'Kode pemulihan 2FA administrator tidak valid atau sudah digunakan.', [
                'user'     => $user,
                'metadata' => ['portal' => 'admin', 'reason' => 'recovery_invalid', 'remaining' => max(0, $remaining)],
            ]);

            return back()->withErrors([
                'recovery_code' => "Kode pemulihan darurat tidak valid atau sudah pernah digunakan. (Sisa kesempatan: {$remaining}x).",
            ]);
        }

        RateLimiter::clear($ipKey);

        $this->logSecurityEvent('2fa_recovery_used', 'Administrator berhasil masuk menggunakan kode pemulihan 2FA.', [
            'user'     => $user,
            'metadata' => ['portal' => 'admin', 'remaining_codes' => count($user->getRecoveryCodes())],
        ]);

        $remember = $request->session()->get('2fa:admin:remember', false);
        $request->session()->forget(['2fa:admin:id', '2fa:admin:remember']);

        Auth::login($user, $remember);
        $this->establishUserSession($request, $user);
        $this->logSecurityEvent('login_success', 'Login administrator berhasil menggunakan kode pemulihan 2FA.', [
            'user'     => $user,
            'metadata' => ['portal' => 'admin', 'method' => 'recovery_code'],
        ]);

        $remainingCodesCount = count($user->getRecoveryCodes());

        return $this->completeAuthenticatedRedirect(
            $request,
            $user,
            route('admin.index'),
            'warning',
            "Akses Darurat Berhasil: Anda masuk menggunakan Kode Pemulihan. Sisa kode cadangan Anda: {$remainingCodesCount} kode."
        );
    }

    /* =========================================================================
     * VERIFIKASI OTP EMAIL (GMAIL / SMTP) KHUSUS WARGA & PETUGAS
     * ========================================================================= */

    public function showOtpChallenge(Request $request, EmailOtpService $otpService, LoginThrottleService $throttle)
    {
        $pending = $this->resolvePendingOtpSession($request);
        if (!$pending) {
            return redirect()->route('login')
                ->with('warning', 'Sesi verifikasi OTP tidak ditemukan atau telah berakhir. Silakan ulangi proses masuk.');
        }

        $otp = LoginOtp::find($pending['otp_id']);
        if (!$otp) {
            $this->clearPendingOtpSession($request);

            return redirect($this->pendingBackUrl($pending))
                ->with('warning', 'Data verifikasi OTP tidak lagi tersedia. Silakan masuk kembali.');
        }

        $lockout = $throttle->getDeviceLockout(
            'otp',
            (string) $request->ip(),
            (int) session('lockout_seconds', 0),
            (int) session('lockout_strike_level', 0),
        );

        $maxResends = max(0, (int) config('auth_security.otp.max_resends', 3));
        $cooldownSeconds = max(10, (int) config('auth_security.otp.resend_cooldown_seconds', 60));

        return view('auth.otp_challenge', [
            'portal'             => $pending['portal'],
            'type'               => $pending['type'],
            'purposeLabel'       => $otpService->purposeLabel($pending['purpose']),
            'maskedEmail'        => $otpService->maskEmail($pending['email']),
            'expiresIn'          => $otp->expiresInSeconds(),
            'resendCooldown'     => $otp->resendAvailableIn($cooldownSeconds),
            'remainingResends'   => max(0, $maxResends - $otp->resend_count),
            'maxResends'         => $maxResends,
            'remainingAttempts'  => $otp->remainingAttempts(),
            'lockoutSeconds'     => $lockout['seconds'],
            'lockoutStrikeLevel' => $lockout['strike_level'],
            'backUrl'            => $this->pendingBackUrl($pending),
        ]);
    }

    public function verifyOtp(Request $request, EmailOtpService $otpService, LoginThrottleService $throttle)
    {
        $pending = $this->resolvePendingOtpSession($request);
        if (!$pending) {
            return redirect()->route('login')
                ->with('warning', 'Sesi verifikasi OTP telah berakhir. Silakan masuk kembali.');
        }

        $ip = (string) $request->ip();
        $email = (string) $pending['email'];
        $portal = (string) $pending['portal'];
        $purpose = (string) $pending['purpose'];
        $userForLog = !empty($pending['user_id']) ? User::find($pending['user_id']) : null;

        $lockout = $throttle->checkLockout('otp', $ip, $email);
        if ($lockout['locked']) {
            $seconds = $lockout['retry_after'];
            $this->logSecurityEvent('otp_locked_out', 'Verifikasi OTP Email dibekukan karena terlalu banyak percobaan salah.', [
                'user'        => $userForLog,
                'actor_email' => $email,
                'metadata'    => [
                    'portal'       => $portal,
                    'purpose'      => $purpose,
                    'scope'        => $lockout['scope'],
                    'retry_after'  => $seconds,
                    'strike_level' => $lockout['strike_level'],
                ],
            ]);

            return back()->withErrors([
                'code' => "Terlalu banyak percobaan kode OTP yang salah. Verifikasi dibekukan sementara selama {$seconds} detik.",
            ])->with('lockout_seconds', $seconds)
              ->with('lockout_strike_level', $lockout['strike_level']);
        }

        $request->validate([
            'code' => ['required', 'string'],
        ], [
            'code.required' => 'Kode OTP 6-digit wajib diisi.',
        ]);

        $otp = LoginOtp::find($pending['otp_id']);
        if (!$otp) {
            $this->clearPendingOtpSession($request);

            return redirect($this->pendingBackUrl($pending))
                ->with('error', 'Kode OTP tidak ditemukan. Silakan ulangi proses autentikasi.');
        }

        $result = $otpService->verify($otp, $email, $purpose, (string) $request->input('code'));

        if (!$result['ok']) {
            $reason = $result['reason'] ?? 'invalid_code';

            if ($reason === 'expired') {
                $this->logSecurityEvent('otp_failed', 'Kode OTP Email ditolak karena telah kedaluwarsa.', [
                    'user'        => $userForLog,
                    'actor_email' => $email,
                    'metadata'    => ['portal' => $portal, 'purpose' => $purpose, 'reason' => 'expired'],
                ]);

                return back()->withErrors([
                    'code' => 'Kode OTP telah kedaluwarsa. Silakan klik "Kirim Ulang Kode OTP" untuk menerima kode baru di email Anda.',
                ]);
            }

            if ($reason === 'already_used') {
                $this->logSecurityEvent('otp_failed', 'Kode OTP Email ditolak karena sudah pernah digunakan atau digantikan.', [
                    'user'        => $userForLog,
                    'actor_email' => $email,
                    'metadata'    => ['portal' => $portal, 'purpose' => $purpose, 'reason' => 'already_used'],
                ]);

                return back()->withErrors([
                    'code' => 'Kode OTP ini sudah digunakan atau digantikan kode baru. Silakan gunakan kode terbaru atau kirim ulang OTP.',
                ]);
            }

            $failure = $throttle->recordFailure('otp', $ip, $email);
            $effectiveRemaining = min($failure['remaining'], (int) ($result['remaining'] ?? 0));

            $this->logSecurityEvent('otp_failed', 'Verifikasi kode OTP Email gagal.', [
                'user'        => $userForLog,
                'actor_email' => $email,
                'metadata'    => [
                    'portal'    => $portal,
                    'purpose'   => $purpose,
                    'reason'    => $reason,
                    'remaining' => max(0, $effectiveRemaining),
                ],
            ]);

            if ($failure['locked']) {
                $seconds = $failure['retry_after'];
                $this->logSecurityEvent('otp_locked_out', 'Verifikasi OTP Email dikunci setelah batas percobaan salah tercapai.', [
                    'user'        => $userForLog,
                    'actor_email' => $email,
                    'metadata'    => [
                        'portal'       => $portal,
                        'purpose'      => $purpose,
                        'scope'        => $failure['scope'],
                        'retry_after'  => $seconds,
                        'strike_level' => $failure['strike_level'],
                    ],
                ]);

                $levelNote = $failure['strike_level'] > 1
                    ? " (Eskalasi Penguncian Tahap {$failure['strike_level']})"
                    : '';

                return back()->withErrors([
                    'code' => "Batas {$failure['max_attempts']}x kesalahan kode OTP tercapai. Verifikasi dibekukan selama {$seconds} detik{$levelNote}.",
                ])->with('lockout_seconds', $seconds)
                  ->with('lockout_strike_level', $failure['strike_level']);
            }

            if ($reason === 'exhausted') {
                return back()->withErrors([
                    'code' => 'Batas percobaan untuk kode OTP ini telah habis. Silakan kirim ulang kode baru atau ulangi proses masuk.',
                ]);
            }

            return back()->withErrors([
                'code' => "Kode OTP 6-digit tidak cocok. (Sisa kesempatan: {$effectiveRemaining}x).",
            ]);
        }

        // Verifikasi OTP berhasil
        $throttle->clear('otp', $ip, $email);
        $this->clearPendingOtpSession($request);

        if ($pending['type'] === 'register') {
            if (User::where('email_hash', BlindIndex::email($email))->exists()) {
                return redirect()->route('login')
                    ->with('info', 'Alamat email ini sudah terdaftar. Silakan masuk menggunakan akun Anda.');
            }

            $user = User::create([
                'name'     => $pending['name'],
                'email'    => $email,
                'phone'    => $pending['phone'],
                'role'     => 'citizen',
                'password' => $pending['password_hash'],
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->acceptTerms($request->ip(), $request->userAgent());

            $this->logSecurityEvent('otp_verified', 'Verifikasi OTP Email pendaftaran akun warga berhasil.', [
                'user'     => $user,
                'metadata' => ['portal' => 'citizen', 'purpose' => $purpose],
            ]);

            $this->logSecurityEvent('terms_accepted', 'Pengguna baru menyetujui Syarat & Ketentuan saat pendaftaran.', [
                'user'     => $user,
                'metadata' => ['source' => 'registration', 'version' => config('terms.current_version', '1.0')],
            ]);

            Auth::login($user);
            $this->establishUserSession($request, $user);
            $this->logSecurityEvent('login_success', 'Pendaftaran akun warga terverifikasi OTP dan sesi login dibuat.', [
                'user'     => $user,
                'metadata' => ['portal' => 'citizen', 'registration' => true, 'method' => 'email_otp'],
            ]);

            $targetUrl = $pending['target_url'] ?? route('reports.create');

            return redirect($targetUrl)
                ->with('success', 'Email berhasil diverifikasi dengan OTP dan pendaftaran akun warga selesai. Anda kini dapat mengajukan pengaduan resmi.');
        }

        // Alur Login Warga atau Petugas
        $user = User::find($pending['user_id']);
        if (!$user || $user->role !== $portal) {
            return redirect($this->pendingBackUrl($pending))
                ->with('error', 'Status akun telah berubah. Silakan masuk kembali.');
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, (bool) ($pending['remember'] ?? false));
        $this->establishUserSession($request, $user);

        $this->logSecurityEvent('otp_verified', 'Verifikasi OTP Email login berhasil.', [
            'user'     => $user,
            'metadata' => ['portal' => $portal, 'purpose' => $purpose],
        ]);

        $portalTitle = $portal === 'officer' ? 'Portal Petugas' : 'Portal Warga';
        $this->logSecurityEvent('login_success', "Login berhasil pada {$portalTitle} setelah verifikasi OTP Email.", [
            'user'     => $user,
            'metadata' => ['portal' => $portal, 'method' => 'email_otp'],
        ]);

        $targetUrl = $pending['target_url'] ?? ($portal === 'officer' ? route('officer.index') : route('home'));
        $flashMessage = $portal === 'officer'
            ? "OTP terverifikasi. Selamat bertugas, {$user->name}. Ruang Operasi Penanganan Lapangan siap digunakan."
            : (($targetUrl !== route('home'))
                ? "OTP terverifikasi. Selamat datang kembali, {$user->name}. Anda telah berhasil masuk."
                : "OTP terverifikasi. Selamat datang kembali, {$user->name}. Anda telah berhasil masuk ke Portal Warga.");

        return $this->completeAuthenticatedRedirect($request, $user, $targetUrl, 'success', $flashMessage);
    }

    public function resendOtp(Request $request, EmailOtpService $otpService, LoginThrottleService $throttle)
    {
        $pending = $this->resolvePendingOtpSession($request);
        if (!$pending) {
            return redirect()->route('login')
                ->with('warning', 'Sesi verifikasi OTP telah berakhir. Silakan ulangi proses masuk.');
        }

        $ip = (string) $request->ip();
        $email = (string) $pending['email'];
        $portal = (string) $pending['portal'];
        $purpose = (string) $pending['purpose'];
        $user = !empty($pending['user_id']) ? User::find($pending['user_id']) : null;

        $lockout = $throttle->checkLockout('otp', $ip, $email);
        if ($lockout['locked']) {
            return back()->withErrors([
                'code' => "Verifikasi OTP sedang dibekukan sementara selama {$lockout['retry_after']} detik.",
            ])->with('lockout_seconds', $lockout['retry_after'])
              ->with('lockout_strike_level', $lockout['strike_level']);
        }

        $currentOtp = LoginOtp::find($pending['otp_id']);
        if (!$currentOtp) {
            $this->clearPendingOtpSession($request);

            return redirect($this->pendingBackUrl($pending))
                ->with('error', 'Data OTP tidak ditemukan. Silakan masuk kembali.');
        }

        try {
            $result = $otpService->resend(
                currentOtp: $currentOtp,
                email: $email,
                user: $user,
                recipientName: $pending['name'] ?? $user?->name,
                ip: $ip,
            );
        } catch (OtpDeliveryException $e) {
            $this->logSecurityEvent('otp_send_failed', 'Pengiriman ulang OTP Email gagal.', [
                'user'        => $user,
                'actor_email' => $email,
                'metadata'    => ['portal' => $portal, 'purpose' => $purpose, 'action' => 'resend'],
            ]);

            return back()->withErrors(['code' => $e->getMessage()]);
        }

        if (!$result['ok']) {
            if (($result['reason'] ?? '') === 'max_resends') {
                return back()->withErrors([
                    'code' => 'Batas maksimal pengiriman ulang kode OTP telah tercapai. Silakan ulangi proses masuk dari awal.',
                ]);
            }

            $wait = (int) ($result['retry_after'] ?? 60);

            return back()->withErrors([
                'code' => "Mohon tunggu {$wait} detik sebelum meminta pengiriman ulang kode OTP.",
            ]);
        }

        /** @var LoginOtp $newOtp */
        $newOtp = $result['otp'];
        $pending['otp_id'] = $newOtp->id;
        $pending['issued_at'] = now()->timestamp;
        $request->session()->put('otp:pending', $pending);

        $this->logSecurityEvent('otp_resent', 'Kode OTP Email baru dikirim ulang ke alamat email pengguna.', [
            'user'        => $user,
            'actor_email' => $email,
            'metadata'    => [
                'portal'       => $portal,
                'purpose'      => $purpose,
                'resend_count' => $newOtp->resend_count,
            ],
        ]);

        return redirect()->route('auth.otp.challenge')
            ->with('success', "Kode OTP baru telah dikirim ke email Anda ({$otpService->maskEmail($email)}). Kode lama tidak lagi berlaku.");
    }

    /* =========================================================================
     * REGISTRASI & LOGOUT
     * ========================================================================= */

    public function showRegister(Request $request, LoginThrottleService $throttle)
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        $redirect = $request->query('redirect', route('reports.create'));
        $lockout = $throttle->getDeviceLockout(
            'register',
            (string) $request->ip(),
            (int) session('lockout_seconds', 0),
            (int) session('lockout_strike_level', 0),
        );
        $lockoutSeconds = $lockout['seconds'];
        $lockoutStrikeLevel = $lockout['strike_level'];

        return view('auth.register', compact('redirect', 'lockoutSeconds', 'lockoutStrikeLevel'));
    }

    public function register(Request $request, LoginThrottleService $throttle, EmailOtpService $otpService)
    {
        $ip = (string) $request->ip();
        $lockout = $throttle->checkLockout('register', $ip);

        if ($lockout['locked']) {
            $seconds = $lockout['retry_after'];
            $this->logSecurityEvent('login_locked_out', 'Pendaftaran akun warga ditolak karena batas percobaan perangkat tercapai.', [
                'actor_email' => (string) $request->input('email', ''),
                'metadata'    => [
                    'portal'       => 'register',
                    'scope'        => $lockout['scope'],
                    'retry_after'  => $seconds,
                    'strike_level' => $lockout['strike_level'],
                ],
            ]);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan pendaftaran dari perangkat ini. Silakan coba lagi dalam {$seconds} detik.",
            ])->with('lockout_seconds', $seconds)
              ->with('lockout_strike_level', $lockout['strike_level'])
              ->exceptInput('password', 'password_confirmation');
        }

        $validated = $request->validate([
            'name'             => ['required', 'string', 'max:255'],
            'email'            => [
                'required',
                'string',
                'email',
                'max:255',
                function ($attribute, $value, $fail) {
                    if (User::where('email_hash', BlindIndex::email($value))->exists()) {
                        $fail('Alamat email ini sudah terdaftar dalam sistem.');
                    }
                },
            ],
            'phone'            => ['required', 'string', 'max:30'],
            'password'         => ['required', 'string', 'min:6', 'confirmed'],
            'terms'            => ['accepted'],
            TurnstileService::RESPONSE_FIELD => [new Turnstile('register')],
        ], [
            'name.required'      => 'Nama lengkap wajib diisi.',
            'email.required'     => 'Alamat email wajib diisi.',
            'phone.required'     => 'Nomor telepon/WhatsApp wajib diisi.',
            'password.required'  => 'Kata sandi wajib diisi.',
            'password.min'       => 'Kata sandi minimal berjumlah 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sesuai.',
            'terms.accepted'     => 'Anda wajib membaca dan menyetujui Syarat & Ketentuan serta Kebijakan Privasi.',
        ]);

        // Catat upaya pendaftaran agar tidak dapat disalahgunakan untuk spam OTP / registrasi massal
        $throttle->recordFailure('register', $ip);

        $redirect = $request->input('redirect', route('reports.create'));
        if (!filter_var($redirect, FILTER_VALIDATE_URL) || !Str::startsWith($redirect, url('/'))) {
            $redirect = route('reports.create');
        }

        if ($otpService->isRegisterOtpEnabled()) {
            try {
                $otp = $otpService->issue(
                    email: $validated['email'],
                    purpose: EmailOtpService::PURPOSE_REGISTER,
                    user: null,
                    recipientName: $validated['name'],
                    ip: $ip,
                );
            } catch (OtpDeliveryException $e) {
                $this->logSecurityEvent('otp_send_failed', 'Pengiriman OTP Email saat pendaftaran warga gagal.', [
                    'actor_email' => $validated['email'],
                    'metadata'    => ['portal' => 'citizen', 'purpose' => EmailOtpService::PURPOSE_REGISTER],
                ]);

                return back()->withErrors([
                    'email' => $e->getMessage(),
                ])->exceptInput('password', 'password_confirmation');
            }

            $request->session()->put('otp:pending', [
                'type'          => 'register',
                'portal'        => 'citizen',
                'purpose'       => EmailOtpService::PURPOSE_REGISTER,
                'otp_id'        => $otp->id,
                'email'         => $validated['email'],
                'name'          => $validated['name'],
                'phone'         => $validated['phone'],
                'password_hash' => Hash::make($validated['password']),
                'target_url'    => $redirect,
                'issued_at'     => now()->timestamp,
            ]);

            $this->logSecurityEvent('otp_sent', 'Kode OTP Email dikirim untuk verifikasi pendaftaran akun warga.', [
                'actor_email' => $validated['email'],
                'metadata'    => ['portal' => 'citizen', 'purpose' => EmailOtpService::PURPOSE_REGISTER],
            ]);

            return redirect()->route('auth.otp.challenge')
                ->with('info', "Kode OTP 6-digit telah dikirim ke email Anda ({$otpService->maskEmail($validated['email'])}). Masukkan kode tersebut untuk menyelesaikan pendaftaran.");
        }

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'phone'    => $validated['phone'],
            'role'     => 'citizen',
            'password' => Hash::make($validated['password']),
        ]);

        $user->acceptTerms($request->ip(), $request->userAgent());

        $this->logSecurityEvent('terms_accepted', 'Pengguna baru menyetujui Syarat & Ketentuan saat pendaftaran.', [
            'user'     => $user,
            'metadata' => ['source' => 'registration', 'version' => config('terms.current_version', '1.0')],
        ]);

        Auth::login($user);
        $this->establishUserSession($request, $user);
        $this->logSecurityEvent('login_success', 'Pendaftaran akun warga berhasil dan sesi login dibuat.', [
            'user'     => $user,
            'metadata' => ['portal' => 'citizen', 'registration' => true],
        ]);

        return redirect($redirect)->with('success', 'Pendaftaran akun warga berhasil dan persetujuan ketentuan telah dicatat. Anda kini dapat mengajukan pengaduan resmi.');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            $user = Auth::user();

            $this->logSecurityEvent('logout', 'Pengguna keluar dari sesi aktif.', [
                'user'     => $user,
                'metadata' => ['portal' => $user->role],
            ]);

            $user->clearSingleSessionIfMatches($request->session()->get('active_session_token'));
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('info', 'Anda telah berhasil keluar dari akun.');
    }

    /* =========================================================================
     * SESSION MANAGEMENT ENDPOINTS (STATUS, HEARTBEAT PING, IDLE LOGOUT)
     * ========================================================================= */

    public function sessionStatus(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([
                'authenticated' => false,
                'reason'        => 'unauthenticated',
                'redirect'      => route('home'),
            ], 401);
        }

        return response()->json([
            'authenticated' => true,
            'idle_timeout'  => (int) config('session_security.idle_timeout_seconds', 900),
        ]);
    }

    public function sessionPing(Request $request)
    {
        $request->session()->put('last_activity_at', now()->timestamp);

        return response()->json([
            'ok'               => true,
            'last_activity_at' => $request->session()->get('last_activity_at'),
        ]);
    }

    public function sessionIdleLogout(Request $request)
    {
        if (Auth::check()) {
            $user = Auth::user();

            $this->logSecurityEvent('idle_timeout', 'Sesi berakhir otomatis karena tidak ada aktivitas.', [
                'user'     => $user,
                'metadata' => ['portal' => $user->role],
            ]);

            $user->clearSingleSessionIfMatches($request->session()->get('active_session_token'));
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = 'Sesi Anda telah berakhir secara otomatis karena layar diam tanpa aktivitas. Anda telah dikembalikan ke halaman awal.';

        if ($request->expectsJson()) {
            $request->session()->flash('info', $message);

            return response()->json([
                'logged_out' => true,
                'redirect'   => route('home'),
                'message'    => $message,
            ]);
        }

        return redirect()->route('home')->with('info', $message);
    }

    /* =========================================================================
     * HELPER
     * ========================================================================= */

    protected function establishUserSession(Request $request, User $user): void
    {
        $request->session()->regenerate();

        $sessionToken = (string) Str::uuid();
        $request->session()->put('active_session_token', $sessionToken);
        $request->session()->put('auth_marker', (string) Str::uuid());
        $request->session()->put('last_activity_at', now()->timestamp);

        // Rotate remember token so stale remember cookies in other browsers cannot silently re-authenticate.
        $user->setRememberToken(Str::random(60));
        $user->startSingleSession($sessionToken, $request->ip(), $request->userAgent());
    }

    /**
     * Verifikasi email (via blind index) dan kata sandi tanpa langsung membuat sesi login.
     */
    protected function verifyCredentials(string $email, string $password): ?User
    {
        $user = User::where('email_hash', BlindIndex::email($email))->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return null;
        }

        return $user;
    }

    /**
     * Terbitkan tantangan Email OTP untuk login Warga atau Petugas.
     */
    protected function initiateLoginOtpChallenge(
        Request $request,
        EmailOtpService $otpService,
        User $user,
        string $portal,
        string $purpose,
        string $targetUrl,
        bool $remember = false
    ) {
        try {
            $otp = $otpService->issue(
                email: $user->email,
                purpose: $purpose,
                user: $user,
                recipientName: $user->name,
                ip: $request->ip(),
            );
        } catch (OtpDeliveryException $e) {
            $this->logSecurityEvent('otp_send_failed', 'Pengiriman OTP Email login gagal.', [
                'user'     => $user,
                'metadata' => ['portal' => $portal, 'purpose' => $purpose],
            ]);

            return back()->withErrors([
                'email' => $e->getMessage(),
            ])->onlyInput('email');
        }

        $request->session()->put('otp:pending', [
            'type'       => 'login',
            'portal'     => $portal,
            'purpose'    => $purpose,
            'otp_id'     => $otp->id,
            'user_id'    => $user->id,
            'email'      => $user->email,
            'name'       => $user->name,
            'remember'   => $remember,
            'target_url' => $targetUrl,
            'issued_at'  => now()->timestamp,
        ]);

        $portalTitle = $portal === 'officer' ? 'Portal Petugas' : 'Portal Warga';
        $this->logSecurityEvent('otp_sent', "Kode OTP Email dikirim untuk verifikasi login {$portalTitle}.", [
            'user'     => $user,
            'metadata' => ['portal' => $portal, 'purpose' => $purpose],
        ]);

        return redirect()->route('auth.otp.challenge')
            ->with('info', "Kata sandi terverifikasi. Kode OTP 6-digit telah dikirim ke email Anda ({$otpService->maskEmail($user->email)}).");
    }

    protected function resolvePendingOtpSession(Request $request): ?array
    {
        $pending = $request->session()->get('otp:pending');
        if (!is_array($pending) || empty($pending['otp_id']) || empty($pending['email']) || empty($pending['purpose'])) {
            return null;
        }

        $ttl = max(60, (int) config('auth_security.otp.challenge_session_ttl_seconds', 600));
        $issuedAt = (int) ($pending['issued_at'] ?? 0);

        if ($issuedAt <= 0 || (now()->timestamp - $issuedAt) > $ttl) {
            $this->clearPendingOtpSession($request);

            return null;
        }

        return $pending;
    }

    protected function clearPendingOtpSession(Request $request): void
    {
        $request->session()->forget('otp:pending');
    }

    protected function pendingBackUrl(array $pending): string
    {
        if (($pending['type'] ?? '') === 'register') {
            return route('register');
        }

        return ($pending['portal'] ?? 'citizen') === 'officer'
            ? route('officer.login')
            : route('login');
    }

    protected function logSecurityEvent(string $event, string $description, array $options = []): void
    {
        app(ActivityLogger::class)->log($event, $description, $options);
    }

    protected function getLockoutSeconds(Request $request, string $portal, int $maxAttempts): int
    {
        $ipKey = 'login_device|' . BlindIndex::value($request->ip()) . '|' . $portal;
        $seconds = 0;

        if (RateLimiter::tooManyAttempts($ipKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($ipKey);
        }

        if (session('lockout_seconds')) {
            $seconds = max($seconds, (int) session('lockout_seconds'));
        }

        return $seconds;
    }

    protected function getTwoFactorLockoutSeconds(Request $request, int $userId, int $maxAttempts): int
    {
        $key = '2fa_device|' . BlindIndex::value($request->ip()) . '|' . $userId;
        $seconds = 0;

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);
        }

        if (session('lockout_seconds')) {
            $seconds = max($seconds, (int) session('lockout_seconds'));
        }

        return $seconds;
    }

    protected function completeAuthenticatedRedirect(Request $request, User $user, string $targetUrl, string $flashType = 'success', string $flashMessage = '')
    {
        if ($user->requiresTermsAcceptance() && !$user->hasAcceptedCurrentTerms()) {
            $request->session()->put('terms.intended_url', $targetUrl);

            return redirect()->route('terms.consent')
                ->with('info', 'Autentikasi berhasil. Silakan tinjau dan setujui Syarat & Ketentuan terlebih dahulu untuk melanjutkan.');
        }

        $response = redirect()->to($targetUrl);

        return $flashMessage !== '' ? $response->with($flashType, $flashMessage) : $response;
    }

    protected function redirectBasedOnRole(User $user)
    {
        return redirect()->route($user->defaultRouteName());
    }
}
