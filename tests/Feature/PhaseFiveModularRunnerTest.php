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
use Database\Seeders\TestModuleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhaseFiveModularRunnerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TestModuleSeeder::class);

        if (! Schema::hasTable('tbl_soal')) {
            Schema::create('tbl_soal', function (Blueprint $table): void {
                $table->increments('id_soal');
                $table->text('soal');
                $table->string('a', 255);
                $table->string('b', 255);
                $table->string('c', 255);
                $table->string('d', 255);
                $table->string('knc_jawaban', 20);
                $table->string('gambar', 100)->default('');
                $table->date('tanggal')->nullable();
                $table->string('aktif', 1)->default('Y');
            });
        }

        if (! Schema::hasTable('disc_id_personalities')) {
            Schema::create('disc_id_personalities', function (Blueprint $table): void {
                $table->increments('id');
                $table->integer('no');
                $table->string('term', 255);
                $table->string('most', 5);
                $table->string('least', 5);
            });
        }

        DB::table('tbl_soal')->insert([
            ['soal' => '2 + 2 = ?', 'a' => '3', 'b' => '4', 'c' => '5', 'd' => '6', 'knc_jawaban' => 'b', 'gambar' => '', 'aktif' => 'Y'],
            ['soal' => 'Ibu kota RI?', 'a' => 'Jakarta', 'b' => 'Bandung', 'c' => 'Surabaya', 'd' => 'Medan', 'knc_jawaban' => 'a', 'gambar' => '', 'aktif' => 'Y'],
        ]);

        DB::table('disc_id_personalities')->insert([
            ['no' => 1, 'term' => 'Tegas', 'most' => 'D', 'least' => 'D'],
            ['no' => 1, 'term' => 'Ramah', 'most' => 'I', 'least' => 'I'],
            ['no' => 1, 'term' => 'Tenang', 'most' => 'S', 'least' => 'S'],
            ['no' => 1, 'term' => 'Teliti', 'most' => 'C', 'least' => 'C'],
        ]);
    }

    public function test_participant_can_run_autosave_submit_multiple_modules_and_auto_score_attempt(): void
    {
        $tes1 = TestModule::where('code', 'tes1')->firstOrFail();
        $disc = TestModule::where('code', 'disc')->firstOrFail();

        $session = TestSession::create([
            'title' => 'Sesi Modular Lengkap',
            'access_method' => AccessMethod::Code,
            'access_code' => 'MOD-01',
            'quota' => 10,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(2),
            'status' => TestSessionStatus::Active,
        ]);

        $sm1 = $session->sessionModules()->create([
            'test_module_id' => $tes1->id,
            'sort_order' => 1,
            'duration_minutes' => 20,
            'min_score' => 50,
        ]);
        $sm2 = $session->sessionModules()->create([
            'test_module_id' => $disc->id,
            'sort_order' => 2,
            'duration_minutes' => 15,
        ]);

        $participant = Participant::create([
            'email' => 'runner@example.com',
            'nama' => 'Peserta Runner',
        ]);

        $attempt = TestAttempt::create([
            'test_session_id' => $session->id,
            'participant_id' => $participant->id,
            'attempt_token' => TestAttempt::generateAttemptToken(),
            'status' => AttemptStatus::Consented,
            'consented_at' => now(),
        ]);

        $state1 = $attempt->moduleStates()->create([
            'test_session_module_id' => $sm1->id,
            'status' => ModuleStatus::Pending,
        ]);
        $state2 = $attempt->moduleStates()->create([
            'test_session_module_id' => $sm2->id,
            'status' => ModuleStatus::Pending,
        ]);

        $sessionData = [EnsureValidAttempt::SESSION_KEY => $attempt->attempt_token];

        // Start module 1 (tes1)
        $this->withSession($sessionData)
            ->post("/sesi/modul/{$state1->id}/mulai")
            ->assertRedirect("/sesi/modul/{$state1->id}");

        $this->assertSame(AttemptStatus::InProgress, $attempt->fresh()->status);
        $this->assertSame(ModuleStatus::InProgress, $state1->fresh()->status);
        $this->assertNotNull($state1->fresh()->ends_at);

        // Open module 1 runner
        $this->withSession($sessionData)
            ->get("/sesi/modul/{$state1->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Participant/ModuleRunner')
                ->has('questions', 2)
            );

        // Autosave partial answer
        $this->withSession($sessionData)
            ->postJson("/sesi/modul/{$state1->id}/autosave", [
                'answers' => ['1' => 'b'],
            ])
            ->assertOk()
            ->assertJson(['status' => 'saved']);

        // Submit module 1 (both correct -> score 100, passed true)
        $this->withSession($sessionData)
            ->post("/sesi/modul/{$state1->id}/submit", [
                'answers' => ['1' => 'b', '2' => 'a'],
            ])
            ->assertRedirect('/sesi/kerjakan');

        $state1->refresh();
        $this->assertSame(ModuleStatus::Completed, $state1->status);
        $this->assertEquals(100.0, (float) $state1->score);
        $this->assertTrue($state1->passed);

        // Start & submit module 2 (disc) -> finalizes attempt to Scored and redirects to /sesi/selesai
        $this->withSession($sessionData)
            ->post("/sesi/modul/{$state2->id}/mulai")
            ->assertRedirect("/sesi/modul/{$state2->id}");

        $this->withSession($sessionData)
            ->post("/sesi/modul/{$state2->id}/submit", [
                'answers' => [
                    '1' => ['m' => 'D', 'l' => 'S'],
                ],
            ])
            ->assertRedirect('/sesi/selesai');

        $state2->refresh();
        $attempt->refresh();
        $this->assertSame(ModuleStatus::Completed, $state2->status);
        $this->assertSame('D', $state2->result_summary['dominant_key']);
        $this->assertSame(AttemptStatus::Scored, $attempt->status);
        $this->assertNotNull($attempt->submitted_at);
    }

    public function test_expired_module_auto_submits_with_timed_out_status(): void
    {
        $tes1 = TestModule::where('code', 'tes1')->firstOrFail();

        $session = TestSession::create([
            'title' => 'Sesi Timeout',
            'access_method' => AccessMethod::Code,
            'access_code' => 'TIMEOUT-01',
            'quota' => 5,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => TestSessionStatus::Active,
        ]);

        $sm1 = $session->sessionModules()->create([
            'test_module_id' => $tes1->id,
            'sort_order' => 1,
            'duration_minutes' => 10,
        ]);

        $participant = Participant::create([
            'email' => 'timeout@example.com',
            'nama' => 'Peserta Timeout',
        ]);

        $attempt = TestAttempt::create([
            'test_session_id' => $session->id,
            'participant_id' => $participant->id,
            'attempt_token' => TestAttempt::generateAttemptToken(),
            'status' => AttemptStatus::InProgress,
            'started_at' => now()->subMinutes(15),
        ]);

        $state = $attempt->moduleStates()->create([
            'test_session_module_id' => $sm1->id,
            'status' => ModuleStatus::InProgress,
            'started_at' => now()->subMinutes(15),
            'ends_at' => now()->subMinutes(5),
            'answers' => ['1' => 'b'],
        ]);

        $this->withSession([EnsureValidAttempt::SESSION_KEY => $attempt->attempt_token])
            ->get("/sesi/modul/{$state->id}")
            ->assertRedirect('/sesi/selesai');

        $state->refresh();
        $attempt->refresh();
        $this->assertSame(ModuleStatus::TimedOut, $state->status);
        $this->assertEquals(50.0, (float) $state->score);
        $this->assertSame(AttemptStatus::Scored, $attempt->status);
    }
}
