<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\InteractsWithEmailOtp;
use Tests\TestCase;

class SessionManagementTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithEmailOtp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Mail::fake();
    }

    protected function createVerifiedCitizen(string $email = 'citizen.session@example.com'): User
    {
        $user = User::create([
            'name'     => 'Warga Uji Sesi',
            'email'    => $email,
            'phone'    => '081234567899',
            'role'     => 'citizen',
            'password' => Hash::make('password123'),
        ]);
        $user->acceptTerms('127.0.0.1', 'PHPUnit');

        return $user;
    }

    public function test_concurrent_login_on_different_browser_invalidates_previous_browser_session(): void
    {
        $user = $this->createVerifiedCitizen();

        // Browser 1 login (dengan verifikasi OTP Email)
        $res1 = $this->post('/login', [
            'email'    => $user->email,
            'password' => 'password123',
        ]);
        $res1->assertRedirect(route('auth.otp.challenge'));
        $this->completeEmailOtp($user->email)->assertRedirect(route('home'));
        $token1 = session('active_session_token');
        $this->assertNotEmpty($token1);
        $this->assertEquals($token1, $user->fresh()->active_session_id);

        // Simulasi Browser 2 (tanpa cookie/sesi Browser 1) login dengan akun yang sama
        $this->app['auth']->logout();
        $this->app['session']->flush();

        $res2 = $this->post('/login', [
            'email'    => $user->email,
            'password' => 'password123',
        ]);
        $res2->assertRedirect(route('auth.otp.challenge'));
        $this->completeEmailOtp($user->email)->assertRedirect(route('home'));
        $token2 = session('active_session_token');
        $this->assertNotEmpty($token2);
        $this->assertNotEquals($token1, $token2);
        $this->assertEquals($token2, $user->fresh()->active_session_id);

        // Browser 1 mencoba mengakses halaman terproteksi -> harus ter-logout & kembali ke landing page
        $stalePageRes = $this->actingAs($user)->withSession([
            'active_session_token' => $token1,
            'last_activity_at'     => now()->timestamp,
        ])->get(route('reports.create'));

        $stalePageRes->assertRedirect(route('home'));
        $stalePageRes->assertSessionHas('warning');
        $this->assertGuest();

        // Browser 1 melakukan polling /session/status -> harus mengembalikan 401 concurrent_login
        $staleStatusRes = $this->actingAs($user)->withSession([
            'active_session_token' => $token1,
            'last_activity_at'     => now()->timestamp,
        ])->getJson(route('session.status'));

        $staleStatusRes->assertStatus(401)
            ->assertJson([
                'authenticated' => false,
                'reason'        => 'concurrent_login',
                'redirect'      => route('home'),
            ]);
        $this->assertGuest();

        // Browser 2 tetap aktif dan bisa mengakses halaman terproteksi
        $activeRes = $this->actingAs($user)->withSession([
            'active_session_token' => $token2,
            'last_activity_at'     => now()->timestamp,
        ])->get(route('reports.create'));

        $activeRes->assertStatus(200);
        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_from_stale_browser_does_not_clear_new_browsers_active_session(): void
    {
        $user = $this->createVerifiedCitizen('stale.logout@example.com');
        $user->startSingleSession('new-browser-token', '10.0.0.2', 'Edge');

        $res = $this->actingAs($user)->withSession([
            'active_session_token' => 'old-browser-token',
            'last_activity_at'     => now()->timestamp,
        ])->post(route('logout'));

        $res->assertRedirect(route('home'));
        $this->assertEquals('new-browser-token', $user->fresh()->active_session_id);
    }

    public function test_idle_timeout_logs_out_user_and_redirects_to_landing_page(): void
    {
        config(['session_security.idle_timeout_seconds' => 300]);

        $user = $this->createVerifiedCitizen('idle.user@example.com');
        $user->startSingleSession('idle-token', '127.0.0.1', 'Chrome');

        // Simulasi display diam selama 305 detik (> 300 detik)
        $res = $this->actingAs($user)->withSession([
            'active_session_token' => 'idle-token',
            'last_activity_at'     => now()->subSeconds(305)->timestamp,
        ])->get(route('reports.create'));

        $res->assertRedirect(route('home'));
        $res->assertSessionHas('info');
        $this->assertGuest();
        $this->assertNull($user->fresh()->active_session_id);
    }

    public function test_session_status_polling_does_not_reset_idle_timer_while_ping_does(): void
    {
        config(['session_security.idle_timeout_seconds' => 300]);

        $user = $this->createVerifiedCitizen('ping.user@example.com');
        $user->startSingleSession('ping-token', '127.0.0.1', 'Chrome');
        $oldTs = now()->subSeconds(120)->timestamp;

        // Polling GET /session/status tidak boleh mereset last_activity_at
        $statusRes = $this->actingAs($user)->withSession([
            'active_session_token' => 'ping-token',
            'last_activity_at'     => $oldTs,
        ])->getJson(route('session.status'));

        $statusRes->assertStatus(200)->assertJson(['authenticated' => true]);
        $this->assertEquals($oldTs, session('last_activity_at'));

        // POST /session/ping (saat user klik "Tetap Masuk") harus memperbarui last_activity_at
        $pingRes = $this->actingAs($user)->withSession([
            'active_session_token' => 'ping-token',
            'last_activity_at'     => $oldTs,
        ])->postJson(route('session.ping'));

        $pingRes->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertGreaterThan($oldTs, session('last_activity_at'));
    }

    public function test_idle_logout_endpoint_clears_session_and_redirects_home(): void
    {
        $user = $this->createVerifiedCitizen('idle.endpoint@example.com');
        $user->startSingleSession('endpoint-token', '127.0.0.1', 'Chrome');

        $res = $this->actingAs($user)->withSession([
            'active_session_token' => 'endpoint-token',
            'last_activity_at'     => now()->timestamp,
        ])->post(route('session.idleLogout'));

        $res->assertRedirect(route('home'));
        $res->assertSessionHas('info');
        $this->assertGuest();
        $this->assertNull($user->fresh()->active_session_id);
    }

    public function test_officer_and_admin_also_enforce_single_active_session(): void
    {
        // Officer login
        $officer = User::create([
            'name'     => 'Petugas Sesi',
            'email'    => 'officer.session@example.com',
            'role'     => 'officer',
            'password' => Hash::make('officerpass123'),
        ]);
        $officer->acceptTerms('127.0.0.1', 'PHPUnit');

        $this->post('/petugas/login', [
            'email'    => $officer->email,
            'password' => 'officerpass123',
        ])->assertRedirect(route('auth.otp.challenge'));
        $this->completeEmailOtp($officer->email)->assertRedirect(route('officer.index'));

        $officerToken = session('active_session_token');
        $this->assertNotEmpty($officerToken);
        $this->assertEquals($officerToken, $officer->fresh()->active_session_id);

        // Admin 2FA login
        $twoFactor = app(TwoFactorService::class);
        $secret = $twoFactor->generateSecretKey();

        $admin = User::create([
            'name'                    => 'Admin Sesi',
            'email'                   => 'admin.session@example.com',
            'role'                    => 'admin',
            'password'                => Hash::make('adminpass123'),
            'two_factor_secret'       => encrypt($secret),
            'two_factor_confirmed_at' => now(),
        ]);
        $admin->acceptTerms('127.0.0.1', 'PHPUnit');

        $this->app['auth']->logout();
        $this->app['session']->flush();

        $this->post('/admin-auth/login', [
            'email'    => $admin->email,
            'password' => 'adminpass123',
        ])->assertRedirect(route('admin.2fa.challenge'));

        $this->post('/admin-auth/verify-2fa', [
            'code' => $twoFactor->getCode($secret),
        ])->assertRedirect(route('admin.index'));

        $adminToken = session('active_session_token');
        $this->assertNotEmpty($adminToken);
        $this->assertEquals($adminToken, $admin->fresh()->active_session_id);
    }
}
