<?php

namespace Tests\Feature;

use App\Enums\AccessMethod;
use App\Enums\AttemptStatus;
use App\Enums\TestSessionStatus;
use App\Models\Participant;
use App\Models\TestAttempt;
use App\Models\TestModule;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\TestModuleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhaseTwoSessionManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('tbl_user')) {
            Schema::create('tbl_user', function (Blueprint $table): void {
                $table->increments('id_user');
                $table->string('username', 40);
                $table->string('password', 100);
                $table->text('nama');
                $table->string('tgl_lahir', 30)->default('');
                $table->string('jk', 20)->default('');
                $table->string('email', 80)->default('');
                $table->string('telp', 13)->default('');
                $table->text('alamat')->default('');
                $table->string('statusaktif', 1)->default('Y');
                $table->string('stat_tes', 10)->default('');
                $table->string('level', 50)->nullable();
            });
        }

        $this->seed(TestModuleSeeder::class);

        $this->admin = User::create([
            'username' => 'hradmin',
            'password' => Hash::make('secret123'),
            'nama' => 'HR Admin',
            'level' => 'Admin',
            'statusaktif' => 'Y',
        ]);
    }

    public function test_admin_can_create_invitation_session_with_ordered_modules(): void
    {
        $tes1 = TestModule::where('code', 'tes1')->firstOrFail();
        $disc = TestModule::where('code', 'disc')->firstOrFail();

        $response = $this->actingAs($this->admin)->post('/admin/sessions', [
            'title' => 'Rekrutmen Engineer Batch 1',
            'description' => 'Batch Q1',
            'access_method' => 'invitation',
            'invitee_name' => 'Budi Engineer',
            'invitee_email' => 'budi.eng@example.com',
            'invitee_phone' => '081234567890',
            'starts_at' => now()->addHour()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'rules' => [
                'require_camera' => true,
                'anti_tab_switch' => true,
                'show_result_to_participant' => false,
                'instructions' => 'Kerjakan dengan tenang.',
                'consent_text' => 'Saya setuju.',
            ],
            'modules' => [
                ['test_module_id' => $disc->id, 'duration_minutes' => 15, 'min_score' => null],
                ['test_module_id' => $tes1->id, 'duration_minutes' => 30, 'min_score' => 70],
            ],
        ]);

        $session = TestSession::firstOrFail();
        $response->assertRedirect("/admin/sessions/{$session->id}");

        $this->assertSame(AccessMethod::Invitation, $session->access_method);
        $this->assertSame(TestSessionStatus::Draft, $session->status);
        $this->assertNull($session->access_code);
        $this->assertNull($session->quota);
        $this->assertCount(2, $session->sessionModules);
        $this->assertSame($disc->id, $session->sessionModules[0]->test_module_id);
        $this->assertSame(1, $session->sessionModules[0]->sort_order);
        $this->assertSame($tes1->id, $session->sessionModules[1]->test_module_id);
        $this->assertSame(2, $session->sessionModules[1]->sort_order);
        $this->assertDatabaseHas('session_invitations', [
            'test_session_id' => $session->id,
            'name' => 'Budi Engineer',
            'email' => 'budi.eng@example.com',
        ]);
    }

    public function test_admin_can_create_by_code_session_and_auto_generate_access_code(): void
    {
        $papi = TestModule::where('code', 'papi')->firstOrFail();

        $response = $this->actingAs($this->admin)->post('/admin/sessions', [
            'title' => 'Walk-in Campus Hiring',
            'access_method' => 'code',
            'access_code' => '',
            'quota' => 100,
            'starts_at' => now()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'modules' => [
                ['test_module_id' => $papi->id, 'duration_minutes' => 20, 'min_score' => null],
            ],
        ]);

        $session = TestSession::firstOrFail();
        $response->assertRedirect("/admin/sessions/{$session->id}");

        $this->assertSame(AccessMethod::Code, $session->access_method);
        $this->assertNotEmpty($session->access_code);
        $this->assertSame(100, $session->quota);

        $oldCode = $session->access_code;
        $this->actingAs($this->admin)
            ->post("/admin/sessions/{$session->id}/regenerate-code")
            ->assertRedirect();

        $session->refresh();
        $this->assertNotSame($oldCode, $session->access_code);
    }

    public function test_validation_rejects_code_session_without_quota_or_without_modules(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/sessions', [
                'title' => 'Invalid Session',
                'access_method' => 'code',
                'starts_at' => now()->format('Y-m-d H:i:s'),
                'ends_at' => now()->addHour()->format('Y-m-d H:i:s'),
                'modules' => [],
            ])
            ->assertSessionHasErrors(['quota', 'modules']);
    }

    public function test_admin_can_view_index_show_update_status_and_protect_deletion_with_attempts(): void
    {
        $tes1 = TestModule::where('code', 'tes1')->firstOrFail();

        $session = TestSession::create([
            'title' => 'Sesi Evaluasi',
            'access_method' => AccessMethod::Code,
            'access_code' => 'EVAL-2026',
            'quota' => 25,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(4),
            'status' => TestSessionStatus::Draft,
            'created_by' => $this->admin->id_user,
        ]);

        $session->sessionModules()->create([
            'test_module_id' => $tes1->id,
            'sort_order' => 1,
            'duration_minutes' => 30,
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/sessions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Sessions/Index')
                ->has('sessions.data', 1)
            );

        $this->actingAs($this->admin)
            ->patch("/admin/sessions/{$session->id}/status", ['status' => 'active'])
            ->assertRedirect();

        $this->assertSame(TestSessionStatus::Active, $session->fresh()->status);

        $participant = Participant::create([
            'email' => 'kandidat@example.com',
            'nama' => 'Kandidat Satu',
        ]);

        TestAttempt::create([
            'test_session_id' => $session->id,
            'participant_id' => $participant->id,
            'attempt_token' => TestAttempt::generateAttemptToken(),
            'status' => AttemptStatus::Verified,
        ]);

        $this->actingAs($this->admin)
            ->delete("/admin/sessions/{$session->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('test_sessions', ['id' => $session->id]);
    }
}
