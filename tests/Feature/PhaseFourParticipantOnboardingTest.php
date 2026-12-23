<?php

namespace Tests\Feature;

use App\Enums\AccessMethod;
use App\Enums\AttemptStatus;
use App\Enums\InvitationStatus;
use App\Enums\ModuleStatus;
use App\Enums\TestSessionStatus;
use App\Models\SessionInvitation;
use App\Models\TestAttempt;
use App\Models\TestModule;
use App\Models\TestSession;
use Database\Seeders\TestModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhaseFourParticipantOnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TestModuleSeeder::class);
    }

    public function test_by_invitation_full_onboarding_flow_and_step_guards(): void
    {
        $disc = TestModule::where('code', 'disc')->firstOrFail();
        $papi = TestModule::where('code', 'papi')->firstOrFail();

        $session = TestSession::create([
            'title' => 'Rekrutmen Analyst',
            'access_method' => AccessMethod::Invitation,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(4),
            'status' => TestSessionStatus::Active,
            'rules' => [
                'require_camera' => true,
                'anti_tab_switch' => true,
                'show_result_to_participant' => false,
                'instructions' => 'Baca dengan teliti.',
                'consent_text' => 'Saya menyetujui aturan.',
            ],
        ]);

        $session->sessionModules()->create(['test_module_id' => $disc->id, 'sort_order' => 1, 'duration_minutes' => 15]);
        $session->sessionModules()->create(['test_module_id' => $papi->id, 'sort_order' => 2, 'duration_minutes' => 20]);

        $invitation = $session->invitations()->create([
            'name' => 'Citra Dewi',
            'email' => 'citra@example.com',
            'phone' => '081234567890',
            'token' => 'INV_TOKEN_CITRA_123',
            'status' => InvitationStatus::Sent,
            'sent_at' => now()->subMinutes(10),
        ]);

        // 1. Opening invite link marks invitation Opened
        $this->get('/invite/INV_TOKEN_CITRA_123')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Participant/InviteVerify'));

        $this->assertSame(InvitationStatus::Opened, $invitation->fresh()->status);

        // 2. Wrong email rejected
        $this->post('/invite/INV_TOKEN_CITRA_123/verify', ['email' => 'salah@example.com'])
            ->assertSessionHasErrors(['email']);

        // 3. Matching email verifies & redirects to profile
        $this->post('/invite/INV_TOKEN_CITRA_123/verify', ['email' => 'CITRA@example.com'])
            ->assertRedirect('/sesi/profil');

        $attempt = TestAttempt::firstOrFail();
        $this->assertSame(AttemptStatus::Verified, $attempt->status);
        $this->assertSame(InvitationStatus::Used, $invitation->fresh()->status);

        // 4. Cannot skip profile to consent
        $this->get('/sesi/persetujuan')->assertRedirect('/sesi/profil');

        // 5. Save profile
        $this->post('/sesi/profil', [
            'nama' => 'Citra Dewi Lestari',
            'phone' => '081234567890',
            'tgl_lahir' => '1997-08-15',
            'jk' => 'Perempuan',
            'pendidikan' => 'S1 Manajemen',
            'posisi_dilamar' => 'Business Analyst',
            'alamat' => 'Jakarta Selatan',
        ])->assertRedirect('/sesi/persetujuan');

        $this->assertSame(AttemptStatus::ProfileCompleted, $attempt->fresh()->status);

        // 6. Consent requires camera photo when require_camera=true
        $this->post('/sesi/persetujuan', ['agreed' => true])
            ->assertSessionHasErrors(['photo']);

        // 7. Upload verification photo then accept consent
        $photo = UploadedFile::fake()->image('selfie.jpg', 320, 240);
        $this->post('/sesi/foto-verifikasi', ['photo' => $photo])
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $this->post('/sesi/persetujuan', ['agreed' => true])
            ->assertRedirect('/sesi/kerjakan');

        $attempt->refresh();
        $this->assertSame(AttemptStatus::Consented, $attempt->status);
        $this->assertNotNull($attempt->consented_at);
        $this->assertCount(2, $attempt->moduleStates);
        $this->assertSame(ModuleStatus::Pending, $attempt->moduleStates->first()->status);

        $this->get('/sesi/kerjakan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Participant/TestLobby')
                ->has('modules', 2)
            );

        // Cleanup uploaded verification photo
        $savedPhoto = ($attempt->webcam_photos ?? [])['verification'] ?? null;
        if ($savedPhoto && file_exists(public_path('assets/fotowebcam/'.$savedPhoto))) {
            @unlink(public_path('assets/fotowebcam/'.$savedPhoto));
        }
    }

    public function test_by_code_enforces_quota_and_supports_resume_without_double_counting(): void
    {
        $tes1 = TestModule::where('code', 'tes1')->firstOrFail();

        $session = TestSession::create([
            'title' => 'Walk-in Batch Quota 1',
            'access_method' => AccessMethod::Code,
            'access_code' => 'WALKIN-01',
            'quota' => 1,
            'starts_at' => now()->subMinutes(15),
            'ends_at' => now()->addHours(2),
            'status' => TestSessionStatus::Active,
            'rules' => ['require_camera' => false],
        ]);

        $session->sessionModules()->create(['test_module_id' => $tes1->id, 'sort_order' => 1, 'duration_minutes' => 30]);

        // First participant claims the only slot
        $this->post('/akses/verify', [
            'access_code' => 'walkin-01',
            'email' => 'peserta1@example.com',
        ])->assertRedirect('/sesi/profil');

        $this->assertSame(0, $session->fresh()->remainingQuota());

        // Second participant is blocked by quota
        $this->flushSession();
        $this->post('/akses/verify', [
            'access_code' => 'WALKIN-01',
            'email' => 'peserta2@example.com',
        ])->assertSessionHasErrors(['access_code']);

        // First participant returns (e.g. browser restarted) -> resumes without consuming extra quota
        $this->flushSession();
        $this->post('/akses/verify', [
            'access_code' => 'WALKIN-01',
            'email' => 'peserta1@example.com',
        ])->assertRedirect('/sesi/profil');

        $this->assertDatabaseCount('test_attempts', 1);
    }

    public function test_unauthenticated_participant_redirected_and_revoked_invite_blocked(): void
    {
        $this->get('/sesi/profil')->assertRedirect('/akses');

        $session = TestSession::create([
            'title' => 'Sesi Revoked',
            'access_method' => AccessMethod::Invitation,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => TestSessionStatus::Active,
        ]);

        $session->invitations()->create([
            'name' => 'Dicabut',
            'email' => 'dicabut@example.com',
            'token' => 'REVOKED_TOKEN',
            'status' => InvitationStatus::Revoked,
        ]);

        $this->post('/invite/REVOKED_TOKEN/verify', ['email' => 'dicabut@example.com'])
            ->assertSessionHasErrors(['email']);
    }
}
