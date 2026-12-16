<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\Report;
use App\Models\ReportSupport;
use App\Models\ReportTimeline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithEmailOtp;
use Tests\TestCase;

class PortalSystemTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithEmailOtp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Mail::fake();
    }

    public function test_public_home_and_map_page_loads_successfully()
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('LAPOR LINGKUNGAN');
        $response->assertSee('Portal Pengawasan &amp; Penanganan Masalah Lingkungan Hidup', false);

        $mapResponse = $this->get('/peta-sebaran');
        $mapResponse->assertStatus(200);
        $mapResponse->assertSee('Peta Sebaran Titik Pengaduan');
    }

    public function test_three_separate_login_portals_and_role_segregation()
    {
        // 1. Citizen login melalui Pintu 1 (/login) -> Verifikasi OTP Email -> Beranda
        $resCitizen = $this->post('/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'wargapassword123',
        ]);
        $resCitizen->assertRedirect(route('auth.otp.challenge'));
        $this->completeEmailOtp('warga@gmail.com')->assertRedirect('/');

        // 2. Petugas mencoba login di Pintu 1 (Warga) -> Ditolak (Enforce Segregation of Access)
        $this->post('/logout');
        $resOfficerWrongDoor = $this->post('/login', [
            'email'    => 'petugas@lapor.go.id',
            'password' => 'petugaspassword123',
        ]);
        $resOfficerWrongDoor->assertSessionHasErrors('email');
        $this->assertGuest();

        // 3. Petugas login melalui Pintu 2 (/petugas/login) -> Verifikasi OTP Email -> Ruang Petugas
        $resOfficer = $this->post('/petugas/login', [
            'email'    => 'petugas@lapor.go.id',
            'password' => 'petugaspassword123',
        ]);
        $resOfficer->assertRedirect(route('auth.otp.challenge'));
        $this->completeEmailOtp('petugas@lapor.go.id')->assertRedirect(route('officer.index'));

        // 4. Warga mencoba login di Pintu 2 (Petugas) -> Ditolak
        $this->post('/logout');
        $resCitizenWrongDoor = $this->post('/petugas/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'wargapassword123',
        ]);
        $resCitizenWrongDoor->assertSessionHasErrors('email');
        $this->assertGuest();

        // 5. Admin login melalui Pintu 3 (/admin-auth/login) -> Memicu Inisialisasi 2FA
        $resAdmin = $this->post('/admin-auth/login', [
            'email'    => 'admin@lapor.go.id',
            'password' => 'adminpassword123',
        ]);
        $resAdmin->assertRedirect(route('admin.2fa.setup'));

        // Selesaikan Setup 2FA Perdana
        $setupRes = $this->get(route('admin.2fa.setup'));
        $setupRes->assertStatus(200);
        $setupRes->assertSee('Setup Two-Factor Authentication (2FA)');

        $secret = session('2fa:setup:secret');
        $twoFactorService = app(\App\Services\TwoFactorService::class);
        $validCode = $twoFactorService->getCode($secret);

        $confirmRes = $this->post(route('admin.2fa.confirm'), [
            'code' => $validCode,
        ]);
        $confirmRes->assertRedirect(route('admin.index'));
        $this->assertAuthenticated();

        // 6. Warga mencoba login di Pintu 3 (Admin) -> Ditolak
        $this->post('/logout');
        $resCitizenAdminDoor = $this->post('/admin-auth/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'wargapassword123',
        ]);
        $resCitizenAdminDoor->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_rate_limiting_and_lockout_cooldown()
    {
        // 1. Citizen Portal: 5 kali gagal dari IP yang sama
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email'    => 'salah' . $i . '@gmail.com',
                'password' => 'wrong-pass',
            ]);
        }

        // Percobaan ke-6 harus ditolak dengan status lockout & sisa detik
        $blockedCitizen = $this->post('/login', [
            'email'    => 'warga@gmail.com',
            'password' => 'any-pass',
        ]);
        $blockedCitizen->assertSessionHas('lockout_seconds');
        $blockedCitizen->assertSessionHasErrors('email');

        // Refresh halaman (GET /login) tetap menampilkan status terkunci dan input disabled
        $refreshLogin = $this->get('/login');
        $refreshLogin->assertStatus(200);
        $refreshLogin->assertSee('Penangguhan Perangkat (Brute-Force Device Lockout)');
        $refreshLogin->assertSee('disabled', false);
        $refreshLogin->assertSee('Akses Terkunci');

        // 2. Admin portal: max 3 failed attempts
        for ($i = 0; $i < 3; $i++) {
            $this->post('/admin-auth/login', [
                'email'    => 'fake-admin@lapor.go.id',
                'password' => 'wrong-pass',
            ]);
        }

        // Percobaan ke-4 harus ditolak dengan status lockout & sisa waktu tunggu (seconds)
        $response = $this->post('/admin-auth/login', [
            'email'    => 'fake-admin@lapor.go.id',
            'password' => 'wrong-pass',
        ]);

        $response->assertSessionHas('lockout_seconds');
        $response->assertSessionHasErrors('email');

        // Refresh halaman admin login (GET /admin-auth/login) tetap terkunci
        $refreshAdmin = $this->get('/admin-auth/login');
        $refreshAdmin->assertStatus(200);
        $refreshAdmin->assertSee('Brute-Force Device Lockout Aktif');
        $refreshAdmin->assertSee('Portal Dibekukan');
    }

    public function test_rbac_access_isolation_for_all_roles()
    {
        $citizen = User::where('email_hash', \App\Services\BlindIndex::email('warga@gmail.com'))->first();
        $officer = User::where('email_hash', \App\Services\BlindIndex::email('petugas@lapor.go.id'))->first();
        $admin = User::where('email_hash', \App\Services\BlindIndex::email('admin@lapor.go.id'))->first();

        // 1. Guest restrictions (redirect ke pintu yang sesuai)
        $this->get('/buat-laporan')->assertRedirect('/login');
        $this->get('/ruang-petugas')->assertRedirect(route('officer.login'));
        $this->get('/panel-admin')->assertRedirect(route('admin.login'));

        // 2. Citizen restrictions
        $this->actingAs($citizen);
        $this->get('/buat-laporan')->assertStatus(200);
        $this->get('/laporan-saya')->assertStatus(200);
        $this->get('/ruang-petugas')->assertStatus(403);
        $this->get('/panel-admin')->assertStatus(403);

        // 3. Officer restrictions & privileges
        $this->actingAs($officer);
        $this->get('/ruang-petugas')->assertStatus(200);
        $this->get('/panel-admin')->assertStatus(403);

        // 4. Admin privileges
        $this->actingAs($admin);
        $this->get('/ruang-petugas')->assertStatus(200);
        $this->get('/panel-admin')->assertStatus(200);
    }

    public function test_citizen_can_submit_anonymous_report_and_blind_masking_applied()
    {
        Storage::fake('public');
        $citizen = User::create([
            'name'                => 'Whistleblower Rahasia',
            'email'               => 'whistleblower@privasi.org',
            'phone'               => '089988776655',
            'role'                => 'citizen',
            'password'            => bcrypt('password123'),
            'terms_accepted_at'   => now(),
            'terms_version'       => (string) config('terms.current_version', '1.0'),
            'terms_accepted_role' => 'citizen',
            'terms_accepted_ip'   => '127.0.0.1',
        ]);
        $officer = User::where('email_hash', \App\Services\BlindIndex::email('petugas@lapor.go.id'))->first();
        $admin   = User::where('email_hash', \App\Services\BlindIndex::email('admin@lapor.go.id'))->first();
        $category = Category::first();

        $this->actingAs($citizen);

        $response = $this->post('/buat-laporan', [
            'title'        => 'Pembuangan Limbah Kimia Ilegal',
            'category_id'  => $category->id,
            'address'      => 'Jl. Industri No. 45',
            'latitude'     => -6.2000,
            'longitude'    => 106.8500,
            'description'  => 'Truk tangki membuang limbah cair pekat ke selokan umum setiap tengah malam.',
            'is_anonymous' => 1,
            'agreement'    => 1,
            'photo'        => UploadedFile::fake()->image('bukti.jpg', 600, 400),
        ]);

        $report = Report::where('title', 'Pembuangan Limbah Kimia Ilegal')->first();
        $this->assertNotNull($report);
        $this->assertTrue($report->is_anonymous);
        $response->assertRedirect(route('reports.show', $report->ticket_number));

        // 1. Publik / Warga: Nama pelapor disamarkan
        $publicRes = $this->get(route('reports.show', $report->ticket_number));
        $publicRes->assertStatus(200);
        $publicRes->assertSee('Warga Terverifikasi');
        $publicRes->assertDontSee($citizen->email);
        $publicRes->assertDontSee($citizen->phone);

        // 2. Petugas Lapangan: SAMA SEKALI TIDAK BOLEH melihat nama asli, email, dan no HP
        $this->actingAs($officer);
        $officerDetailRes = $this->get(route('reports.show', $report->ticket_number));
        $officerDetailRes->assertStatus(200);
        $officerDetailRes->assertDontSee($citizen->phone);
        $officerDetailRes->assertDontSee($citizen->name);
        $officerDetailRes->assertSee('Kerahasiaan Pelapor Terproteksi');

        $officerRoomRes = $this->get(route('officer.index'));
        $officerRoomRes->assertStatus(200);
        $officerRoomRes->assertDontSee($citizen->phone);
        $officerRoomRes->assertDontSee($citizen->name);
        $officerRoomRes->assertSee('Identitas Pelapor Dilindungi');

        // 3. Super Admin Zero-Trust: Awalnya identitas disamarkan dengan prinsip Zero-Trust
        $this->post('/logout');
        $this->actingAs($admin);
        $adminDetailRes = $this->get(route('reports.show', $report->ticket_number));
        $adminDetailRes->assertStatus(200);
        $adminDetailRes->assertSee('Audit Otoritas Super Admin');
        $adminDetailRes->assertSee('Buka Identitas (Justification Form)');
        $adminDetailRes->assertDontSee($citizen->phone);

        // 4. Petugas atau warga lain dilarang keras membuka identitas pelapor
        $this->post('/logout');
        $this->actingAs($officer);
        $forbiddenUnmask = $this->post(route('reports.unmask', $report->ticket_number), [
            'reason'       => 'Coba intip identitas pelapor',
            'confirmation' => 1,
        ]);
        $forbiddenUnmask->assertStatus(403);

        // 5. Admin membuka identitas dengan justifikasi audit resmi
        $this->post('/logout');
        $this->actingAs($admin);
        $unmaskRes = $this->post(route('reports.unmask', $report->ticket_number), [
            'reason'       => 'Investigasi resmi laporan pembuangan limbah B3 ilegal',
            'confirmation' => 1,
        ]);
        $unmaskRes->assertRedirect(route('reports.show', $report->ticket_number) . '#audit-identitas');

        $unmaskLog = \App\Models\AuditUnmaskLog::where('report_id', $report->id)
            ->where('admin_id', $admin->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($unmaskLog);
        $this->assertSame('Investigasi resmi laporan pembuangan limbah B3 ilegal', $unmaskLog->reason);

        // Setelah di-unmask, data identitas terbuka khusus untuk Admin dengan stempel audit
        $adminUnmaskedRes = $this->get(route('reports.show', $report->ticket_number));
        $adminUnmaskedRes->assertStatus(200);
        $adminUnmaskedRes->assertSee('UNMASKED / AUDIT RESMI');
        $adminUnmaskedRes->assertSee($citizen->name);
        $adminUnmaskedRes->assertSee($citizen->phone);
        $adminUnmaskedRes->assertSee('Investigasi resmi laporan pembuangan limbah B3 ilegal');

        // Log audit tercatat di Panel Admin tab audit_logs
        $adminLogTabRes = $this->get(route('admin.index', ['tab' => 'audit_logs']));
        $adminLogTabRes->assertStatus(200);
        $adminLogTabRes->assertSee('#SEC-LOG-');
        $adminLogTabRes->assertSee('Investigasi resmi laporan pembuangan limbah B3 ilegal');
    }

    public function test_masked_two_way_clarification_chat()
    {
        $citizen = User::where('email_hash', \App\Services\BlindIndex::email('warga@gmail.com'))->first();
        $officer = User::where('email_hash', \App\Services\BlindIndex::email('petugas@lapor.go.id'))->first();
        $stranger = User::where('email_hash', \App\Services\BlindIndex::email('siti@gmail.com'))->first();

        $report = Report::create([
            'ticket_number' => Report::generateTicketNumber(),
            'user_id'       => $citizen->id,
            'category_id'   => Category::first()->id,
            'title'         => 'Bau Menyengat Saluran Pabrik',
            'description'   => 'Laporan bau gas menyengat dari saluran pembuangan.',
            'address'       => 'Jl. Rawa No. 12',
            'is_anonymous'  => 1,
            'status'        => 'pending',
            'upvotes_count' => 0,
        ]);

        // 1. Pelapor mengirim pesan klarifikasi rahasia
        $this->actingAs($citizen);
        $citizenMsgRes = $this->post(route('reports.sendMessage', $report->ticket_number), [
            'message' => 'Patokan lokasi dekat tiang trafo listrik warna oranye.',
        ]);
        $citizenMsgRes->assertRedirect(route('reports.show', $report->ticket_number) . '#ruang-klarifikasi');

        $message = \App\Models\ReportMessage::where('report_id', $report->id)
            ->where('user_id', $citizen->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($message);
        $this->assertSame('Patokan lokasi dekat tiang trafo listrik warna oranye.', $message->message);

        // 2. Petugas melihat pesan pelapor tanpa mengetahui nomor HP / email pelapor
        $this->actingAs($officer);
        $officerChatView = $this->get(route('reports.show', $report->ticket_number));
        $officerChatView->assertStatus(200);
        $officerChatView->assertSee('Patokan lokasi dekat tiang trafo listrik warna oranye.');
        $officerChatView->assertSee('Warga Pelapor (Identitas Terproteksi)');
        $officerChatView->assertDontSee($citizen->phone);

        // Petugas membalas pesan klarifikasi
        $officerReplyRes = $this->post(route('reports.sendMessage', $report->ticket_number), [
            'message' => 'Baik laporan diterima, tim teknis segera meluncur ke dekat tiang trafo.',
        ]);
        $officerReplyRes->assertRedirect(route('reports.show', $report->ticket_number) . '#ruang-klarifikasi');

        // 3. Warga lain yang bukan pemilik laporan DILARANG mengirim pesan klarifikasi
        $this->actingAs($stranger);
        $strangerChatRes = $this->post(route('reports.sendMessage', $report->ticket_number), [
            'message' => 'Saya menyusup ke ruang obrolan rahasia.',
        ]);
        $strangerChatRes->assertStatus(403);
    }

    public function test_citizen_can_toggle_support_upvote()
    {
        $citizen = User::where('email_hash', \App\Services\BlindIndex::email('warga@gmail.com'))->first();
        $report = Report::first();
        $initialVotes = $report->upvotes_count;

        $this->actingAs($citizen);

        // Upvote
        $this->post(route('reports.support', $report->ticket_number));
        $report->refresh();
        $this->assertEquals($initialVotes + 1, $report->upvotes_count);
        $this->assertTrue($report->isSupportedBy($citizen));

        // Downvote / Undo Upvote
        $this->post(route('reports.support', $report->ticket_number));
        $report->refresh();
        $this->assertEquals($initialVotes, $report->upvotes_count);
        $this->assertFalse($report->isSupportedBy($citizen));
    }

    public function test_officer_workflow_and_status_advance()
    {
        $officer = User::where('email_hash', \App\Services\BlindIndex::email('petugas@lapor.go.id'))->first();
        $report = Report::where('status', 'pending')->first();

        if (!$report) {
            $citizen = User::where('role', 'citizen')->first();
            $category = Category::first();
            $report = Report::create([
                'ticket_number' => Report::generateTicketNumber(),
                'user_id'       => $citizen->id,
                'category_id'   => $category->id,
                'title'         => 'Uji Validasi Petugas',
                'description'   => 'Deskripsi uji validasi alur kerja petugas.',
                'address'       => 'Jl. Uji No. 1',
                'status'        => 'pending',
                'upvotes_count' => 0,
            ]);
        }

        $this->actingAs($officer);

        // 1. Officer quick accepts
        $acceptRes = $this->post(route('officer.quickAccept', $report->id));
        $acceptRes->assertRedirect(route('officer.index', ['tab' => 'in_progress']));

        $report->refresh();
        $this->assertEquals('in_progress', $report->status);

        // 2. Officer resolves with note and proof image
        Storage::fake('public');
        $resolveRes = $this->post(route('officer.updateStatus', $report->id), [
            'status'      => 'resolved',
            'notes'       => 'Pekerjaan perbaikan jalan berlubang selesai dengan pengaspalan hotmix.',
            'proof_image' => UploadedFile::fake()->image('hasil.jpg', 600, 400),
        ]);
        $resolveRes->assertRedirect(route('officer.index', ['tab' => 'resolved']));

        $report->refresh();
        $this->assertEquals('resolved', $report->status);
        $timeline = \App\Models\ReportTimeline::where('report_id', $report->id)
            ->where('status', 'resolved')
            ->latest('id')
            ->first();

        $this->assertNotNull($timeline);
        $this->assertSame('Pekerjaan perbaikan jalan berlubang selesai dengan pengaspalan hotmix.', $timeline->notes);
    }

    public function test_admin_can_add_officer_and_manage_categories()
    {
        $admin = User::where('email_hash', \App\Services\BlindIndex::email('admin@lapor.go.id'))->first();
        $this->actingAs($admin);

        // 1. Add officer
        $addRes = $this->post(route('admin.addOfficer'), [
            'name'     => 'Bambang Sudarsono S.T.',
            'email'    => 'bambang.petugas@lapor.go.id',
            'phone'    => '081233445566',
            'password' => 'secret123',
        ]);
        $addRes->assertRedirect(route('admin.index', ['tab' => 'users']));

        $newOfficer = User::where('email_hash', \App\Services\BlindIndex::email('bambang.petugas@lapor.go.id'))->first();
        $this->assertNotNull($newOfficer);
        $this->assertEquals('officer', $newOfficer->role);

        // 2. Add category
        $catRes = $this->post(route('admin.addCategory'), [
            'name'        => 'Kebisingan Industri Berat',
            'description' => 'Aktivitas pabrik malam hari melebihi ambang batas baku desibel suara.',
        ]);
        $catRes->assertRedirect(route('admin.index', ['tab' => 'categories']));

        $this->assertDatabaseHas('categories', [
            'name' => 'Kebisingan Industri Berat',
        ]);

        // 3. Admin change role of citizen to officer
        $targetUser = User::where('email_hash', \App\Services\BlindIndex::email('siti@gmail.com'))->first();
        $roleRes = $this->post(route('admin.changeRole', $targetUser->id), [
            'new_role' => 'officer',
        ]);
        $roleRes->assertRedirect(route('admin.index', ['tab' => 'users']));
        $targetUser->refresh();
        $this->assertEquals('officer', $targetUser->role);
    }

    public function test_admin_two_factor_authentication_lifecycle_and_security()
    {
        $admin = User::where('email_hash', \App\Services\BlindIndex::email('admin@lapor.go.id'))->first();
        $twoFactorService = app(\App\Services\TwoFactorService::class);

        // 1. Password login pertama mengarahkan ke setup jika 2FA belum aktif
        $resLogin = $this->post('/admin-auth/login', [
            'email'    => 'admin@lapor.go.id',
            'password' => 'adminpassword123',
        ]);
        $resLogin->assertRedirect(route('admin.2fa.setup'));
        $this->assertGuest();

        // 2. Akses halaman setup 2FA
        $this->get(route('admin.2fa.setup'))->assertStatus(200);
        $secret = session('2fa:setup:secret');
        $this->assertNotNull($secret);

        // 3. Konfirmasi dengan kode OTP salah -> Ditolak
        $resWrongSetup = $this->post(route('admin.2fa.confirm'), [
            'code' => '000000',
        ]);
        $resWrongSetup->assertSessionHasErrors('code');
        $this->assertGuest();

        // 4. Konfirmasi dengan kode OTP valid -> 2FA Aktif & Terotentikasi ke Panel Admin
        $validCode = $twoFactorService->getCode($secret);
        $resCorrectSetup = $this->post(route('admin.2fa.confirm'), [
            'code' => $validCode,
        ]);
        $resCorrectSetup->assertRedirect(route('admin.index'));
        $this->assertAuthenticated();

        $admin->refresh();
        $this->assertTrue($admin->hasTwoFactorEnabled());
        $this->assertNotEmpty($admin->getRecoveryCodes());

        // 5. Logout & Login Ulang -> Sekarang memicu 2FA Challenge (Bukan Setup lagi)
        $this->post('/logout');
        $this->assertGuest();

        $resSecondLogin = $this->post('/admin-auth/login', [
            'email'    => 'admin@lapor.go.id',
            'password' => 'adminpassword123',
        ]);
        $resSecondLogin->assertRedirect(route('admin.2fa.challenge'));
        $this->assertGuest(); // Belum diberi sesi penuh

        // 6. Masukkan kode OTP salah pada tantangan 2FA -> Gagal
        $resWrongChallenge = $this->post(route('admin.2fa.verify'), [
            'code' => '999999',
        ]);
        $resWrongChallenge->assertSessionHasErrors('code');
        $this->assertGuest();

        // 7. Masukkan kode OTP valid -> Berhasil masuk
        $newValidCode = $twoFactorService->getCode($secret);
        $resCorrectChallenge = $this->post(route('admin.2fa.verify'), [
            'code' => $newValidCode,
        ]);
        $resCorrectChallenge->assertRedirect(route('admin.index'));
        $this->assertAuthenticated();

        // 8. Uji Pencegahan Replay Attack (Mencoba pakai kode yang sama lagi)
        $this->post('/logout');
        $this->post('/admin-auth/login', [
            'email'    => 'admin@lapor.go.id',
            'password' => 'adminpassword123',
        ]);
        $resReplay = $this->post(route('admin.2fa.verify'), [
            'code' => $newValidCode,
        ]);
        $resReplay->assertSessionHasErrors('code');
        $this->assertGuest();

        // 9. Uji Masuk dengan Emergency Recovery Code
        $recoveryCodes = $admin->getRecoveryCodes();
        $chosenCode = $recoveryCodes[0];

        $resRecovery = $this->post(route('admin.2fa.recovery'), [
            'recovery_code' => $chosenCode,
        ]);
        $resRecovery->assertRedirect(route('admin.index'));
        $this->assertAuthenticated();

        // Pastikan kode pemulihan yang sudah dipakai langsung hangus (One-Time Use)
        $admin->refresh();
        $this->assertNotContains($chosenCode, $admin->getRecoveryCodes());
        $this->assertCount(count($recoveryCodes) - 1, $admin->getRecoveryCodes());
    }

    public function test_admin_security_activity_tab_loads()
    {
        $admin = User::where('email_hash', \App\Services\BlindIndex::email('admin@lapor.go.id'))->first();

        $this->actingAs($admin);

        app(\App\Services\ActivityLogger::class)->log('login_success', 'Uji log keamanan dari test suite.', [
            'user' => $admin,
            'metadata' => ['portal' => 'admin', 'test' => true],
        ]);

        $response = $this->get(route('admin.index', ['tab' => 'security']));

        $response->assertStatus(200);
        $response->assertSee('Keamanan', false);
        $response->assertSee('Log Aktivitas', false);
        $response->assertSee('Retensi otomatis 30 hari');
        $response->assertSee('Uji log keamanan dari test suite.');
    }
}
