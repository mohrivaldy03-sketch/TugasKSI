<?php

namespace Tests\Feature;

use App\Mail\LoginOtpMail;
use App\Models\ActivityLog;
use App\Models\LoginOtp;
use App\Models\User;
use App\Services\BlindIndex;
use App\Services\EmailOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\Concerns\InteractsWithEmailOtp;
use Tests\TestCase;

class OtpAndLoginSecurityTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithEmailOtp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Mail::fake();
    }

    public function test_citizen_login_requires_email_otp_and_completes_end_to_end(): void
    {
        $res = $this->post('/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'wargapassword123',
        ]);

        $res->assertRedirect(route('auth.otp.challenge'));
        $this->assertGuest();

        Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) {
            return $mail->hasTo('warga@gmail.com') && preg_match('/^\d{6}$/', $mail->otpCode) === 1;
        });

        // Kode OTP tidak boleh tersimpan sebagai plaintext di database
        $otp = LoginOtp::latest('id')->first();
        $this->assertNotNull($otp);
        $plainCode = $this->lastOtpCodeFor('warga@gmail.com');
        $this->assertNotSame($plainCode, $otp->code_hash);
        $this->assertSame(64, strlen($otp->code_hash));

        // Halaman tantangan menampilkan alamat email tersamar (tidak menampilkan kode OTP)
        $challengePage = $this->get(route('auth.otp.challenge'));
        $challengePage->assertOk();
        $challengePage->assertSee('wa***a@gmail.com');
        $challengePage->assertDontSee($plainCode);

        // Verifikasi kode OTP valid
        $verifyRes = $this->post(route('auth.otp.verify'), [
            'code' => $plainCode,
        ]);

        $verifyRes->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertNotNull($otp->fresh()->consumed_at);
        $this->assertDatabaseHas('activity_logs', [
            'event' => 'otp_sent',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'event' => 'otp_verified',
        ]);
    }

    public function test_officer_login_requires_email_otp_and_completes_end_to_end(): void
    {
        $res = $this->post('/petugas/login', [
            'email'    => 'petugas@lapor.go.id',
            'password' => 'petugaspassword123',
        ]);

        $res->assertRedirect(route('auth.otp.challenge'));
        $this->assertGuest();

        Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) {
            return $mail->hasTo('petugas@lapor.go.id');
        });

        $verifyRes = $this->completeEmailOtp('petugas@lapor.go.id');
        $verifyRes->assertRedirect(route('officer.index'));
        $this->assertAuthenticated();
    }

    public function test_citizen_registration_requires_email_otp_before_account_creation(): void
    {
        $regRes = $this->post('/register', [
            'name'                  => 'Dewi Kartika',
            'email'                 => 'dewi.kartika@gmail.com',
            'phone'                 => '081234567891',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'terms'                 => '1',
        ]);

        $regRes->assertRedirect(route('auth.otp.challenge'));
        $this->assertGuest();

        // Akun belum boleh dibuat di tabel users sebelum OTP diverifikasi
        $this->assertNull(User::where('email_hash', BlindIndex::email('dewi.kartika@gmail.com'))->first());

        $verifyRes = $this->completeEmailOtp('dewi.kartika@gmail.com');
        $verifyRes->assertRedirect(route('reports.create'));
        $this->assertAuthenticated();

        $user = User::where('email_hash', BlindIndex::email('dewi.kartika@gmail.com'))->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasAcceptedCurrentTerms());
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        // Pastikan akun baru bisa logout dan login kembali menggunakan password yang didaftarkan
        $this->post('/logout');
        $this->assertGuest();

        $relogin = $this->post('/login', [
            'email'    => 'dewi.kartika@gmail.com',
            'password' => 'rahasia123',
        ]);
        $relogin->assertRedirect(route('auth.otp.challenge'));
        $this->completeEmailOtp('dewi.kartika@gmail.com')->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_otp_attempts_decrement_and_trigger_lockout_after_five_failures(): void
    {
        $this->post('/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'wargapassword123',
        ])->assertRedirect(route('auth.otp.challenge'));

        $validCode = $this->lastOtpCodeFor('warga@gmail.com');
        $wrongCode = $validCode === '111111' ? '222222' : '111111';

        for ($i = 0; $i < 4; $i++) {
            $fail = $this->post(route('auth.otp.verify'), ['code' => $wrongCode]);
            $fail->assertSessionHasErrors('code');
            $this->assertGuest();
        }

        // Kesalahan ke-5 harus mengunci verifikasi OTP dan menghanguskan kode OTP
        $fifthFail = $this->post(route('auth.otp.verify'), ['code' => $wrongCode]);
        $fifthFail->assertSessionHasErrors('code');
        $fifthFail->assertSessionHas('lockout_seconds');
        $this->assertGuest();

        $otp = LoginOtp::latest('id')->first();
        $this->assertNotNull($otp->consumed_at);

        // Percobaan ke-6 (meski memakai kode valid) harus tetap ditolak karena terkunci
        $blocked = $this->post(route('auth.otp.verify'), ['code' => $validCode]);
        $blocked->assertSessionHasErrors('code');
        $blocked->assertSessionHas('lockout_seconds');
        $this->assertGuest();

        $this->assertDatabaseHas('activity_logs', [
            'event' => 'otp_locked_out',
        ]);
    }

    public function test_expired_and_replayed_otp_codes_are_rejected(): void
    {
        // 1. Uji OTP kedaluwarsa (> 5 menit)
        $this->post('/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'wargapassword123',
        ])->assertRedirect(route('auth.otp.challenge'));

        $expiredCode = $this->lastOtpCodeFor('warga@gmail.com');
        $this->travel(305)->seconds();

        $expiredRes = $this->post(route('auth.otp.verify'), ['code' => $expiredCode]);
        $expiredRes->assertSessionHasErrors('code');
        $this->assertGuest();

        // 2. Uji anti-replay (kode yang sudah dipakai tidak bisa dipakai ulang)
        $this->travelBack();
        $this->post('/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'wargapassword123',
        ])->assertRedirect(route('auth.otp.challenge'));

        $otpRecord = LoginOtp::latest('id')->first();
        $usedCode = $this->lastOtpCodeFor('warga@gmail.com');

        $this->post(route('auth.otp.verify'), ['code' => $usedCode])
            ->assertRedirect(route('home'));
        $this->assertAuthenticated();

        // Paksa uji replay langsung ke EmailOtpService
        $service = app(EmailOtpService::class);
        $replay = $service->verify($otpRecord, 'warga@gmail.com', EmailOtpService::PURPOSE_LOGIN_CITIZEN, $usedCode);
        $this->assertFalse($replay['ok']);
        $this->assertSame('already_used', $replay['reason']);
    }

    public function test_otp_resend_enforces_cooldown_invalidates_old_code_and_caps_max_resends(): void
    {
        $this->post('/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'wargapassword123',
        ])->assertRedirect(route('auth.otp.challenge'));

        $firstCode = $this->lastOtpCodeFor('warga@gmail.com');

        // Kirim ulang sebelum 60 detik -> ditolak cooldown
        $earlyResend = $this->post(route('auth.otp.resend'));
        $earlyResend->assertSessionHasErrors('code');

        // Lewati cooldown 60 detik -> berhasil kirim ulang 1, 2, 3
        for ($i = 1; $i <= 3; $i++) {
            $this->travel(61)->seconds();
            $resend = $this->post(route('auth.otp.resend'));
            $resend->assertRedirect(route('auth.otp.challenge'));
            $resend->assertSessionHas('success');
        }

        $latestCode = $this->lastOtpCodeFor('warga@gmail.com');

        // Kirim ulang ke-4 -> ditolak karena melebihi batas maks 3x resend
        $this->travel(61)->seconds();
        $overLimit = $this->post(route('auth.otp.resend'));
        $overLimit->assertSessionHasErrors('code');

        // Kode pertama tidak berlaku lagi (jika berbeda dari kode terbaru)
        if ($firstCode !== $latestCode) {
            $this->post(route('auth.otp.verify'), ['code' => $firstCode])
                ->assertSessionHasErrors('code');
            $this->assertGuest();
        }

        // Kode terbaru berhasil memverifikasi
        $this->post(route('auth.otp.verify'), ['code' => $latestCode])
            ->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $this->assertDatabaseHas('activity_logs', [
            'event' => 'otp_resent',
        ]);
    }

    public function test_admin_cannot_bypass_google_authenticator_2fa_via_officer_portal(): void
    {
        $res = $this->post('/petugas/login', [
            'email'    => 'admin@lapor.go.id',
            'password' => 'adminpassword123',
        ]);

        $res->assertSessionHasErrors('email');
        $res->assertSessionHas('redirect_portal');
        $this->assertGuest();

        // Admin tidak boleh terautentikasi atau mengakses panel admin
        $this->get(route('admin.index'))->assertRedirect(route('admin.login'));

        // Admin tetap memakai Google Authenticator lewat portal admin yang tidak diubah
        $adminLogin = $this->post('/admin-auth/login', [
            'email'    => 'admin@lapor.go.id',
            'password' => 'adminpassword123',
        ]);
        $adminLogin->assertRedirect(route('admin.2fa.setup'));
        $this->assertGuest();
    }

    public function test_wrong_portal_login_attempts_count_toward_rate_limit_lockout(): void
    {
        // 5x percobaan login petugas melalui portal warga -> harus berujung lockout
        for ($i = 0; $i < 4; $i++) {
            $res = $this->post('/login', [
                'email'    => 'petugas@lapor.go.id',
                'password' => 'petugaspassword123',
            ]);
            $res->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        $fifth = $this->post('/login', [
            'email'    => 'petugas@lapor.go.id',
            'password' => 'petugaspassword123',
        ]);
        $fifth->assertSessionHasErrors('email');
        $fifth->assertSessionHas('lockout_seconds');
        $this->assertGuest();
    }

    public function test_progressive_lockout_escalates_duration_on_repeated_lockouts_and_resets_on_success(): void
    {
        // Putaran 1: 5x gagal di portal warga -> lockout dasar ~60 detik (tahap 1)
        for ($i = 0; $i < 5; $i++) {
            $res = $this->post('/login', [
                'email'    => 'warga@gmail.com',
                'password' => 'salah-terus',
            ]);
        }

        $firstLockoutSeconds = (int) session('lockout_seconds');
        $this->assertGreaterThan(0, $firstLockoutSeconds);
        $this->assertLessThanOrEqual(60, $firstLockoutSeconds);
        $this->assertSame(1, (int) session('lockout_strike_level'));

        // Tunggu sampai lockout putaran 1 habis (62 detik)
        $this->travel(62)->seconds();

        // Putaran 2: 5x gagal lagi -> durasi kunci meningkat (2x = ~120 detik, tahap 2)
        for ($i = 0; $i < 5; $i++) {
            $res2 = $this->post('/login', [
                'email'    => 'warga@gmail.com',
                'password' => 'salah-lagi',
            ]);
        }

        $secondLockoutSeconds = (int) session('lockout_seconds');
        $this->assertGreaterThan(60, $secondLockoutSeconds);
        $this->assertLessThanOrEqual(120, $secondLockoutSeconds);
        $this->assertSame(2, (int) session('lockout_strike_level'));

        // Halaman GET /login menampilkan eskalasi tahap 2
        $this->get('/login')->assertSee('Eskalasi Penguncian Tahap 2');

        // Tunggu sampai lockout putaran 2 habis lalu login sukses -> strike counter ter-reset
        $this->travel(125)->seconds();
        $this->post('/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'wargapassword123',
        ])->assertRedirect(route('auth.otp.challenge'));

        // Logout / ulang gagal 5x -> durasi kembali ke tahap 1 (<= 60 detik)
        $this->app['session']->forget('otp:pending');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email'    => 'warga@gmail.com',
                'password' => 'salah-baru',
            ]);
        }

        $resetLockoutSeconds = (int) session('lockout_seconds');
        $this->assertGreaterThan(0, $resetLockoutSeconds);
        $this->assertLessThanOrEqual(60, $resetLockoutSeconds);
        $this->assertSame(1, (int) session('lockout_strike_level'));
    }

    public function test_register_endpoint_is_rate_limited(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/register', [
                'name'                  => "Pendaftar {$i}",
                'email'                 => "pendaftar{$i}@gmail.com",
                'phone'                 => '08120000000' . $i,
                'password'              => 'secret123',
                'password_confirmation' => 'secret123',
                'terms'                 => '1',
            ])->assertRedirect(route('auth.otp.challenge'));
        }

        // Permintaan ke-6 dari IP yang sama harus ditolak oleh rate limiter register
        $blocked = $this->post('/register', [
            'name'                  => 'Pendaftar 6',
            'email'                 => 'pendaftar6@gmail.com',
            'phone'                 => '081200000006',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
            'terms'                 => '1',
        ]);

        $blocked->assertSessionHasErrors('email');
        $blocked->assertSessionHas('lockout_seconds');
    }

    public function test_otp_delivery_failure_handles_smtp_exception_gracefully_and_invalidates_otp(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->with('warga@gmail.com')
            ->andThrow(new RuntimeException('SMTP connection refused'));

        $res = $this->post('/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'wargapassword123',
        ]);

        $res->assertSessionHasErrors('email');
        $this->assertGuest();

        // OTP yang sempat dibuat harus langsung dihanguskan (consumed_at terisi)
        $otp = LoginOtp::latest('id')->first();
        $this->assertNotNull($otp);
        $this->assertNotNull($otp->consumed_at);

        $this->assertDatabaseHas('activity_logs', [
            'event' => 'otp_send_failed',
        ]);
    }

    public function test_otp_challenge_page_complies_with_strict_csp_headers(): void
    {
        $this->post('/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'wargapassword123',
        ])->assertRedirect(route('auth.otp.challenge'));

        $response = $this->get(route('auth.otp.challenge'));
        $response->assertOk();

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([^']+)'/", $csp);

        preg_match("/script-src 'self' 'nonce-([^']+)'/", $csp, $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $this->assertStringContainsString('nonce="' . $matches[1] . '"', (string) $response->getContent());
    }

    public function test_artisan_auth_test_otp_mail_command_sends_otp_mail(): void
    {
        $this->artisan('auth:test-otp-mail', ['email' => 'uji.smtp@gmail.com'])
            ->assertExitCode(0);

        Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) {
            return $mail->hasTo('uji.smtp@gmail.com');
        });
    }
}
