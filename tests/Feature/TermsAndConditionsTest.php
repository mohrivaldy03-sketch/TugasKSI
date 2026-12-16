<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\InteractsWithEmailOtp;
use Tests\TestCase;

class TermsAndConditionsTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithEmailOtp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Mail::fake();
    }

    public function test_public_terms_and_privacy_pages_load_successfully()
    {
        $termsRes = $this->get(route('terms.show'));
        $termsRes->assertStatus(200);
        $termsRes->assertSee('Syarat & Ketentuan Portal Lapor Lingkungan');
        $termsRes->assertSee('Warga / Pelapor Umum');
        $termsRes->assertSee('Petugas Lapangan Operasional');
        $termsRes->assertSee('Administrator Sistem (Privileged Access)');

        $privacyRes = $this->get(route('privacy.show'));
        $privacyRes->assertStatus(200);
        $privacyRes->assertSee('Kebijakan Privasi Portal Lapor Lingkungan');
    }

    public function test_citizen_registration_requires_terms_acceptance_and_logs_audit()
    {
        // 1. Registrasi tanpa mencentang terms ditolak
        $failRes = $this->post('/register', [
            'name'                  => 'Rina Kusuma',
            'email'                 => 'rina@example.com',
            'phone'                 => '081234567890',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
        ]);
        $failRes->assertSessionHasErrors('terms');
        $this->assertDatabaseMissing('users', ['email' => 'rina@example.com']);

        // 2. Registrasi dengan mencentang terms -> verifikasi OTP Email -> berhasil & tercatat di audit
        $okRes = $this->post('/register', [
            'name'                  => 'Rina Kusuma',
            'email'                 => 'rina@example.com',
            'phone'                 => '081234567890',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
            'terms'                 => '1',
        ]);
        $okRes->assertRedirect(route('auth.otp.challenge'));
        $this->completeEmailOtp('rina@example.com')->assertRedirect(route('reports.create'));
        $this->assertAuthenticated();

        $user = User::where('email_hash', \App\Services\BlindIndex::email('rina@example.com'))->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasAcceptedCurrentTerms());
        $this->assertEquals(config('terms.current_version'), $user->terms_version);
        $this->assertEquals('citizen', $user->terms_accepted_role);

        $this->assertDatabaseHas('terms_acceptances', [
            'user_id'       => $user->id,
            'role'          => 'citizen',
            'terms_version' => config('terms.current_version'),
        ]);
    }

    public function test_citizen_without_terms_consent_is_blocked_until_accepted()
    {
        $citizen = User::create([
            'name'     => 'Warga Lama',
            'email'    => 'wargalama@example.com',
            'phone'    => '081211112222',
            'role'     => 'citizen',
            'password' => Hash::make('password123'),
        ]);

        // Login -> verifikasi OTP Email -> mengarahkan ke gerbang persetujuan T&C
        $loginRes = $this->post('/login', [
            'email'    => 'wargalama@example.com',
            'password' => 'password123',
        ]);
        $loginRes->assertRedirect(route('auth.otp.challenge'));
        $this->completeEmailOtp('wargalama@example.com')->assertRedirect(route('terms.consent'));
        $this->assertAuthenticatedAs($citizen);

        // Akses rute terproteksi warga dicegat ke /persetujuan-ketentuan
        $this->get(route('reports.create'))->assertRedirect(route('terms.consent'));

        // RBAC tetap berjalan lebih dulu (warga tidak boleh mengakses panel admin -> 403)
        $this->get(route('admin.index'))->assertStatus(403);

        // Submit tanpa checkbox ditolak
        $this->post(route('terms.accept'), [])->assertSessionHasErrors('terms_agreement');

        // Submit persetujuan berhasil & membuka akses ke tujuan awal
        $acceptRes = $this->post(route('terms.accept'), [
            'terms_agreement' => '1',
        ]);
        $acceptRes->assertRedirect(route('reports.create'));

        $citizen->refresh();
        $this->assertTrue($citizen->hasAcceptedCurrentTerms());
        $this->get(route('reports.create'))->assertStatus(200);
    }

    public function test_newly_added_officer_must_accept_integrity_pact_before_officer_workspace()
    {
        $admin = User::where('email_hash', \App\Services\BlindIndex::email('admin@lapor.go.id'))->first();
        $this->actingAs($admin);

        $this->post(route('admin.addOfficer'), [
            'name'     => 'Petugas Baru',
            'email'    => 'petugasbaru@lapor.go.id',
            'phone'    => '081299001122',
            'password' => 'petugas123',
        ])->assertRedirect(route('admin.index', ['tab' => 'users']));

        $officer = User::where('email_hash', \App\Services\BlindIndex::email('petugasbaru@lapor.go.id'))->first();
        $this->assertFalse($officer->hasAcceptedCurrentTerms());

        // Petugas login lewat Pintu 2 -> verifikasi OTP Email -> diarahkan ke halaman Pakta Integritas Petugas
        $this->post('/logout');
        $loginRes = $this->post('/petugas/login', [
            'email'    => 'petugasbaru@lapor.go.id',
            'password' => 'petugas123',
        ]);
        $loginRes->assertRedirect(route('auth.otp.challenge'));
        $this->completeEmailOtp('petugasbaru@lapor.go.id')->assertRedirect(route('terms.consent'));

        // Halaman consent menampilkan Pakta Integritas Petugas
        $consentPage = $this->get(route('terms.consent'));
        $consentPage->assertStatus(200);
        $consentPage->assertSee('Pakta Integritas & Kode Etik Petugas Lapangan');

        // Akses langsung ke /ruang-petugas dicegat
        $this->get(route('officer.index'))->assertRedirect(route('terms.consent'));

        // Menyetujui Pakta Integritas -> masuk ke Ruang Petugas
        $this->post(route('terms.accept'), ['terms_agreement' => '1'])
            ->assertRedirect(route('officer.index'));

        $this->get(route('officer.index'))->assertStatus(200);
        $this->assertDatabaseHas('terms_acceptances', [
            'user_id' => $officer->id,
            'role'    => 'officer',
        ]);
    }

    public function test_admin_without_terms_consent_is_gated_after_two_factor_auth()
    {
        $admin = User::where('email_hash', \App\Services\BlindIndex::email('admin@lapor.go.id'))->first();
        $admin->update([
            'terms_accepted_at'   => null,
            'terms_version'       => null,
            'terms_accepted_role' => null,
        ]);

        // 1. Login Pintu 3 -> Setup 2FA terlebih dahulu
        $this->post('/admin-auth/login', [
            'email'    => 'admin@lapor.go.id',
            'password' => 'adminpassword123',
        ])->assertRedirect(route('admin.2fa.setup'));

        $this->get(route('admin.2fa.setup'))->assertStatus(200);
        $secret = session('2fa:setup:secret');
        $validCode = app(TwoFactorService::class)->getCode($secret);

        // 2. Setelah lolos 2FA, admin belum setuju T&C -> diarahkan ke gerbang Pakta Integritas Admin
        $this->post(route('admin.2fa.confirm'), ['code' => $validCode])
            ->assertRedirect(route('terms.consent'));

        $consentPage = $this->get(route('terms.consent'));
        $consentPage->assertStatus(200);
        $consentPage->assertSee('Pakta Integritas Privileged Access & Kepatuhan Audit Administrator');

        // 3. Akses ke /panel-admin dicegat sebelum menyetujui
        $this->get(route('admin.index'))->assertRedirect(route('terms.consent'));

        // 4. Setelah menyetujui, akses ke /panel-admin terbuka dan tercatat di audit
        $this->post(route('terms.accept'), ['terms_agreement' => '1'])
            ->assertRedirect(route('admin.index'));

        $this->get(route('admin.index'))->assertStatus(200);
        $this->assertDatabaseHas('terms_acceptances', [
            'user_id'       => $admin->id,
            'role'          => 'admin',
            'terms_version' => config('terms.current_version'),
        ]);
    }

    public function test_promoted_user_must_reaccept_terms_for_new_role()
    {
        $admin = User::where('email_hash', \App\Services\BlindIndex::email('admin@lapor.go.id'))->first();
        $citizen = User::where('email_hash', \App\Services\BlindIndex::email('siti@gmail.com'))->first();

        $this->assertTrue($citizen->hasAcceptedCurrentTerms());

        // Admin mempromosikan citizen menjadi officer
        $this->actingAs($admin)
            ->post(route('admin.changeRole', $citizen->id), ['new_role' => 'officer'])
            ->assertRedirect(route('admin.index', ['tab' => 'users']));

        $citizen->refresh();
        $this->assertEquals('officer', $citizen->role);
        $this->assertFalse($citizen->hasAcceptedCurrentTerms());

        // User yang baru dipromosikan wajib menyetujui Pakta Integritas Officer
        $this->actingAs($citizen)
            ->get(route('officer.index'))
            ->assertRedirect(route('terms.consent'));
    }
}
