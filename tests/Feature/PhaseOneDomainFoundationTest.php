<?php

namespace Tests\Feature;

use App\Enums\AccessMethod;
use App\Enums\AttemptStatus;
use App\Enums\InvitationStatus;
use App\Enums\ModuleStatus;
use App\Enums\TestSessionStatus;
use App\Models\AttemptModuleState;
use App\Models\Participant;
use App\Models\SessionInvitation;
use App\Models\TestAttempt;
use App\Models\TestModule;
use App\Models\TestSession;
use App\Models\TestSessionModule;
use Database\Seeders\TestModuleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseOneDomainFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_four_psychotest_modules_idempotently(): void
    {
        $this->seed(TestModuleSeeder::class);
        $this->seed(TestModuleSeeder::class);

        $this->assertDatabaseCount('test_modules', 4);
        $this->assertEqualsCanonicalizing(
            ['tes1', 'tes2', 'disc', 'papi'],
            TestModule::pluck('code')->all(),
        );
    }

    public function test_session_modules_invitations_attempts_and_module_states_relationships(): void
    {
        $this->seed(TestModuleSeeder::class);

        $disc = TestModule::where('code', 'disc')->firstOrFail();
        $papi = TestModule::where('code', 'papi')->firstOrFail();

        $session = TestSession::create([
            'title' => 'Rekrutmen Staff IT Q4',
            'description' => 'Sesi psikotes batch 1',
            'access_method' => AccessMethod::Invitation,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(3),
            'status' => TestSessionStatus::Active,
            'rules' => [
                'require_camera' => true,
                'show_result_to_participant' => false,
            ],
        ]);

        $sessionDisc = TestSessionModule::create([
            'test_session_id' => $session->id,
            'test_module_id' => $disc->id,
            'sort_order' => 1,
            'duration_minutes' => 15,
        ]);

        $sessionPapi = TestSessionModule::create([
            'test_session_id' => $session->id,
            'test_module_id' => $papi->id,
            'sort_order' => 2,
            'duration_minutes' => 20,
        ]);

        $invitation = SessionInvitation::create([
            'test_session_id' => $session->id,
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'token' => SessionInvitation::generateToken(),
            'status' => InvitationStatus::Sent,
            'sent_at' => now(),
            'expires_at' => now()->addDay(),
        ]);

        $participant = Participant::create([
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'nama' => 'Budi Santoso',
            'tgl_lahir' => '1998-05-12',
            'jk' => 'Laki-laki',
            'pendidikan' => 'S1 Teknik Informatika',
            'posisi_dilamar' => 'Backend Engineer',
        ]);

        $attempt = TestAttempt::create([
            'test_session_id' => $session->id,
            'participant_id' => $participant->id,
            'session_invitation_id' => $invitation->id,
            'attempt_token' => TestAttempt::generateAttemptToken(),
            'status' => AttemptStatus::InProgress,
            'consented_at' => now()->subMinutes(5),
            'started_at' => now()->subMinutes(4),
        ]);

        $state = AttemptModuleState::create([
            'test_attempt_id' => $attempt->id,
            'test_session_module_id' => $sessionDisc->id,
            'status' => ModuleStatus::InProgress,
            'started_at' => now()->subMinutes(2),
            'ends_at' => now()->addMinutes(13),
            'answers' => ['q1' => ['m' => 'D', 'l' => 'S']],
        ]);

        $this->assertTrue($session->isOpenNow());
        $this->assertNull($session->remainingQuota());
        $this->assertCount(2, $session->sessionModules);
        $this->assertSame($sessionDisc->id, $session->sessionModules->first()->id);
        $this->assertSame($sessionPapi->id, $session->sessionModules->last()->id);
        $this->assertTrue($invitation->isUsable());
        $this->assertTrue($participant->hasCompleteProfile());
        $this->assertSame($attempt->id, $invitation->attempt->id);
        $this->assertSame(AttemptStatus::InProgress, $attempt->status);
        $this->assertFalse($attempt->status->isFinished());
        $this->assertGreaterThan(700, $state->remainingSeconds());
        $this->assertFalse($state->isExpired());
    }

    public function test_by_code_session_tracks_remaining_quota_and_prevents_duplicate_participant_attempt(): void
    {
        $session = TestSession::create([
            'title' => 'Walk-in Campus Hiring',
            'access_method' => AccessMethod::Code,
            'access_code' => TestSession::generateAccessCode(),
            'quota' => 2,
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addHours(2),
            'status' => TestSessionStatus::Active,
        ]);

        $participant = Participant::create([
            'email' => 'siti@example.com',
            'nama' => 'Siti Aminah',
        ]);

        $this->assertSame(2, $session->remainingQuota());

        TestAttempt::create([
            'test_session_id' => $session->id,
            'participant_id' => $participant->id,
            'attempt_token' => TestAttempt::generateAttemptToken(),
            'status' => AttemptStatus::Verified,
        ]);

        $this->assertSame(1, $session->remainingQuota());
        $this->assertFalse($participant->hasCompleteProfile());

        $this->expectException(QueryException::class);

        TestAttempt::create([
            'test_session_id' => $session->id,
            'participant_id' => $participant->id,
            'attempt_token' => TestAttempt::generateAttemptToken(),
            'status' => AttemptStatus::Verified,
        ]);
    }
}
