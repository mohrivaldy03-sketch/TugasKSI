<?php

namespace Tests\Feature;

use App\Mail\LoginOtpMail;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use App\Services\BlindIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TurnstileSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Mail::fake();

        config([
            'services.turnstile.enabled'          => true,
            'services.turnstile.site_key'         => 'test-site-key',
            'services.turnstile.secret_key'       => 'test-secret-key',
            'services.turnstile.verify_url'       => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            'services.turnstile.bypass'           => false,
            'services.turnstile.allowed_hostnames' => [],
            // Paksa captcha tetap aktif pada automated test ini.
            'services.turnstile.enforce_in_tests' => true,
        ]);
    }

    public function test_widget_and_strict_csp_are_rendered_on_all_protected_forms(): void
    {
        $forms = [
            ['/login', 'login_citizen'],
            ['/petugas/login', 'login_officer'],
            ['/admin-auth/login', 'login_admin'],
            ['/register', 'register'],
        ];

        foreach ($forms as [$url, $action]) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('class="cf-turnstile', false);
            $response->assertSee('data-sitekey="test-site-key"', false);
            $response->assertSee('data-action="' . $action . '"', false);
            $response->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js', false);

            $csp = (string) $response->headers->get('Content-Security-Policy');
            $this->assertMatchesRegularExpression(
                "/script-src 'self' 'nonce-[^']+' https:\/\/challenges\.cloudflare\.com/",
                $csp
            );
            $this->assertStringContainsString('frame-src https://challenges.cloudflare.com', $csp);
            $this->assertStringContainsString("connect-src 'self' https://challenges.cloudflare.com", $csp);
            $this->assertDoesNotMatchRegularExpression("/script-src\\s[^;]*'unsafe-inline'/", $csp);

            preg_match("/script-src 'self' 'nonce-([^']+)'/", $csp, $matches);
            $this->assertNotEmpty($matches[1] ?? null);
            $this->assertStringContainsString('nonce="' . $matches[1] . '"', (string) $response->getContent());
        }

        // Form buat laporan (butuh login warga)
        $citizen = User::where('email_hash', BlindIndex::email('warga@gmail.com'))->firstOrFail();
        $reportPage = $this->actingAs($citizen)->get('/buat-laporan');
        $reportPage->assertOk();
        $reportPage->assertSee('data-action="create_report"', false);
        $reportPage->assertSee('data-sitekey="test-site-key"', false);
    }

    public function test_captcha_is_bypassed_automatically_in_testing_by_default(): void
    {
        config(['services.turnstile.enforce_in_tests' => false]);

        $response = $this->get('/login');
        $response->assertOk();
        $response->assertDontSee('challenges.cloudflare.com', false);

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('challenges.cloudflare.com', $csp);

        // Tanpa token pun login tetap berjalan karena bypass testing.
        $this->post('/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'wargapassword123',
        ])->assertRedirect(route('auth.otp.challenge'));

        Mail::assertSent(LoginOtpMail::class);
    }

    public function test_login_portals_reject_missing_token_without_calling_cloudflare_or_issuing_otp(): void
    {
        Http::fake();

        $portals = [
            ['/login', 'warga@gmail.com', 'wargapassword123'],
            ['/petugas/login', 'petugas@lapor.go.id', 'petugaspassword123'],
            ['/admin-auth/login', 'admin@lapor.go.id', 'adminpassword123'],
        ];

        foreach ($portals as [$url, $email, $password]) {
            $response = $this->post($url, [
                'email'    => $email,
                'password' => $password,
            ]);

            $response->assertSessionHasErrors('cf-turnstile-response');
            $this->assertGuest();
        }

        Http::assertNothingSent();
        $this->assertDatabaseCount('login_otps', 0);
        Mail::assertNothingSent();
    }

    public function test_registration_rejects_missing_token(): void
    {
        Http::fake();

        $response = $this->post('/register', [
            'name'                  => 'Warga Tanpa Captcha',
            'email'                 => 'tanpacaptcha@gmail.com',
            'phone'                 => '081234567899',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'terms'                 => '1',
        ]);

        $response->assertSessionHasErrors('cf-turnstile-response');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email_hash' => BlindIndex::email('tanpacaptcha@gmail.com')]);
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_report_submission_rejects_missing_token(): void
    {
        Http::fake();

        $citizen = User::where('email_hash', BlindIndex::email('warga@gmail.com'))->firstOrFail();
        $category = Category::firstOrFail();
        $initialReportCount = Report::count();

        $response = $this->actingAs($citizen)->post('/buat-laporan', [
            'title'       => 'Laporan Tanpa Captcha',
            'category_id' => $category->id,
            'address'     => 'Jl. Uji Keamanan No. 1',
            'description' => 'Laporan ini seharusnya ditolak karena token captcha tidak ada.',
            'agreement'   => 1,
        ]);

        $response->assertSessionHasErrors('cf-turnstile-response');
        $this->assertSame($initialReportCount, Report::count());
        Http::assertNothingSent();
    }

    public function test_valid_token_allows_login_and_is_verified_with_expected_payload(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success'    => true,
                'hostname'   => 'localhost',
                'action'     => 'login_citizen',
                'error-codes' => [],
            ]),
        ]);

        $response = $this->post('/login', [
            'email'                  => 'warga@gmail.com',
            'password'               => 'wargapassword123',
            'cf-turnstile-response'  => 'valid-token',
        ]);

        $response->assertRedirect(route('auth.otp.challenge'));
        $this->assertGuest();
        Mail::assertSent(LoginOtpMail::class);

        Http::assertSent(function (ClientRequest $request) {
            return $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
                && $request['secret'] === 'test-secret-key'
                && $request['response'] === 'valid-token'
                && $request['remoteip'] === '127.0.0.1';
        });
    }

    public function test_valid_tokens_allow_registration_and_report_submission(): void
    {
        Http::fake(function (ClientRequest $request) {
            $action = match ($request['response']) {
                'register-token' => 'register',
                'report-token'   => 'create_report',
                default          => 'unknown',
            };

            return Http::response([
                'success'    => true,
                'hostname'   => 'localhost',
                'action'     => $action,
                'error-codes' => [],
            ]);
        });

        $this->post('/register', [
            'name'                   => 'Warga Terverifikasi Captcha',
            'email'                  => 'captchaok@gmail.com',
            'phone'                  => '081234567890',
            'password'               => 'rahasia123',
            'password_confirmation'  => 'rahasia123',
            'terms'                  => '1',
            'cf-turnstile-response'  => 'register-token',
        ])->assertRedirect(route('auth.otp.challenge'));

        $citizen = User::where('email_hash', BlindIndex::email('warga@gmail.com'))->firstOrFail();
        $category = Category::firstOrFail();

        $reportResponse = $this->actingAs($citizen)->post('/buat-laporan', [
            'title'                  => 'Laporan Dengan Captcha Valid',
            'category_id'            => $category->id,
            'address'                => 'Jl. Uji Keamanan No. 2',
            'description'            => 'Laporan ini lolos karena token Turnstile valid.',
            'agreement'              => 1,
            'cf-turnstile-response'  => 'report-token',
        ]);

        $report = Report::where('title', 'Laporan Dengan Captcha Valid')->first();
        $this->assertNotNull($report);
        $reportResponse->assertRedirect(route('reports.show', $report->ticket_number));
    }

    public function test_invalid_mismatched_and_wrong_hostname_tokens_are_rejected_and_logged(): void
    {
        config(['services.turnstile.allowed_hostnames' => ['localhost']]);

        Http::fake(function (ClientRequest $request) {
            return match ($request['response']) {
                'invalid-token' => Http::response([
                    'success'     => false,
                    'error-codes' => ['invalid-input-response'],
                ]),
                'wrong-action' => Http::response([
                    'success'  => true,
                    'hostname' => 'localhost',
                    'action'   => 'login_officer',
                ]),
                'wrong-host' => Http::response([
                    'success'  => true,
                    'hostname' => 'evil.example',
                    'action'   => 'login_citizen',
                ]),
                default => Http::response([
                    'success'  => true,
                    'hostname' => 'localhost',
                    'action'   => 'login_citizen',
                ]),
            };
        });

        foreach (['invalid-token', 'wrong-action', 'wrong-host'] as $token) {
            $this->post('/login', [
                'email'                 => 'warga@gmail.com',
                'password'              => 'wargapassword123',
                'cf-turnstile-response' => $token,
            ])->assertSessionHasErrors('cf-turnstile-response');

            $this->assertGuest();
        }

        $this->assertSame(3, ActivityLog::where('event', 'captcha_failed')->count());
        Mail::assertNothingSent();
    }

    public function test_network_failure_fails_closed_and_logs_captcha_failure(): void
    {
        Http::fake([
            '*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection timed out'),
        ]);

        $response = $this->post('/login', [
            'email'                 => 'warga@gmail.com',
            'password'              => 'wargapassword123',
            'cf-turnstile-response' => 'any-token',
        ]);

        $response->assertSessionHasErrors('cf-turnstile-response');
        $this->assertGuest();
        Mail::assertNothingSent();

        $log = ActivityLog::where('event', 'captcha_failed')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('verification_unavailable', $log->metadata['reason'] ?? null);
    }
}
