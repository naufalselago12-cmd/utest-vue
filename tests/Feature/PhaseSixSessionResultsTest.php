<?php

namespace Tests\Feature;

use App\Enums\AccessMethod;
use App\Enums\AttemptStatus;
use App\Enums\ModuleStatus;
use App\Enums\TestSessionStatus;
use App\Http\Middleware\EnsureValidAttempt;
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

class PhaseSixSessionResultsTest extends TestCase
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

    public function test_admin_can_view_session_results_attempt_detail_and_export_csv(): void
    {
        $tes1 = TestModule::where('code', 'tes1')->firstOrFail();
        $disc = TestModule::where('code', 'disc')->firstOrFail();

        $session = TestSession::create([
            'title' => 'Rekrutmen Finance 2026',
            'access_method' => AccessMethod::Invitation,
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->addHours(2),
            'status' => TestSessionStatus::Active,
            'rules' => ['show_result_to_participant' => true],
            'created_by' => $this->admin->id_user,
        ]);

        $sm1 = $session->sessionModules()->create([
            'test_module_id' => $tes1->id,
            'sort_order' => 1,
            'duration_minutes' => 30,
            'min_score' => 70,
        ]);
        $sm2 = $session->sessionModules()->create([
            'test_module_id' => $disc->id,
            'sort_order' => 2,
            'duration_minutes' => 15,
        ]);

        $participant = Participant::create([
            'email' => 'dimas@example.com',
            'nama' => 'Dimas Pratama',
            'phone' => '081299998888',
            'posisi_dilamar' => 'Finance Analyst',
        ]);

        $attempt = TestAttempt::create([
            'test_session_id' => $session->id,
            'participant_id' => $participant->id,
            'attempt_token' => TestAttempt::generateAttemptToken(),
            'status' => AttemptStatus::Scored,
            'started_at' => now()->subMinutes(40),
            'submitted_at' => now()->subMinutes(5),
        ]);

        $attempt->moduleStates()->create([
            'test_session_module_id' => $sm1->id,
            'status' => ModuleStatus::Completed,
            'score' => 85.0,
            'passed' => true,
            'result_summary' => [
                'type' => 'tes1',
                'total' => 20,
                'benar' => 17,
                'salah' => 3,
                'kosong' => 0,
                'score' => 85.0,
            ],
        ]);

        $attempt->moduleStates()->create([
            'test_session_module_id' => $sm2->id,
            'status' => ModuleStatus::Completed,
            'result_summary' => [
                'type' => 'disc',
                'dominant_key' => 'C',
                'dominant_name' => 'Conscientiousness',
                'most' => ['D' => 2, 'I' => 3, 'S' => 4, 'C' => 10, 'N' => 5],
                'least' => ['D' => 8, 'I' => 6, 'S' => 5, 'C' => 2, 'N' => 3],
                'change' => ['D' => -6, 'I' => -3, 'S' => -1, 'C' => 8],
            ],
        ]);

        // 1. Session Results Table
        $this->actingAs($this->admin)
            ->get("/admin/sessions/{$session->id}/results")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Sessions/Results')
                ->has('attempts.data', 1)
                ->where('stats.scored', 1)
            );

        // 2. Individual Attempt Detail
        $this->actingAs($this->admin)
            ->get("/admin/attempts/{$attempt->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Attempts/Show')
                ->where('attempt.participant.nama', 'Dimas Pratama')
                ->has('attempt.modules', 2)
            );

        // 3. Export CSV
        $csvRes = $this->actingAs($this->admin)
            ->get("/admin/sessions/{$session->id}/results/export");

        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('Dimas Pratama', $csvContent);
        $this->assertStringContainsString('85.0 (Lulus)', $csvContent);
        $this->assertStringContainsString('C (Conscientiousness)', $csvContent);

        // 4. Participant Completed page shows moduleSummaries when show_result_to_participant=true
        $this->withSession([EnsureValidAttempt::SESSION_KEY => $attempt->attempt_token])
            ->get('/sesi/selesai')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Participant/Completed')
                ->where('showResult', true)
                ->has('moduleSummaries', 2)
            );
    }
}
