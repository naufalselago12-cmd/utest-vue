<?php

namespace Tests\Feature;

use App\Enums\AccessMethod;
use App\Enums\InvitationStatus;
use App\Enums\TestSessionStatus;
use App\Mail\SessionInvitationMail;
use App\Models\SessionInvitation;
use App\Models\TestModule;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\TestModuleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhaseThreeInvitationSystemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private TestSession $session;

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

        $this->admin = User::create([
            'username' => 'hradmin',
            'password' => Hash::make('secret123'),
            'nama' => 'HR Admin',
            'level' => 'Admin',
            'statusaktif' => 'Y',
        ]);

        $this->session = TestSession::create([
            'title' => 'Rekrutmen Product Manager (Personal)',
            'access_method' => AccessMethod::Invitation,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDays(2),
            'status' => TestSessionStatus::Active,
            'created_by' => $this->admin->id_user,
        ]);
    }

    public function test_by_invitation_session_allows_only_one_participant(): void
    {
        $this->actingAs($this->admin)
            ->post("/admin/sessions/{$this->session->id}/invitations", [
                'name' => 'Andi Wijaya',
                'email' => 'ANDI@Example.com',
                'phone' => '08123456789',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('session_invitations', 1);
        $this->assertDatabaseHas('session_invitations', [
            'test_session_id' => $this->session->id,
            'name' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'status' => InvitationStatus::Pending->value,
        ]);

        // Second invitee in the same By Invitation session is blocked
        $this->actingAs($this->admin)
            ->post("/admin/sessions/{$this->session->id}/invitations", [
                'name' => 'Peserta Kedua',
                'email' => 'kedua@example.com',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('session_invitations', 1);
    }

    public function test_admin_can_send_email_regenerate_link_revoke_and_delete_personal_invitation(): void
    {
        Mail::fake();

        $inv = $this->session->invitations()->create([
            'name' => 'Maya Sari',
            'email' => 'maya@example.com',
            'phone' => '0899999999',
            'token' => SessionInvitation::generateToken(),
            'status' => InvitationStatus::Pending,
        ]);

        $oldToken = $inv->token;

        $this->actingAs($this->admin)
            ->post("/admin/sessions/{$this->session->id}/invitations/{$inv->id}/send")
            ->assertRedirect();

        Mail::assertQueued(SessionInvitationMail::class, fn (SessionInvitationMail $mail): bool => $mail->hasTo('maya@example.com'));
        $this->assertSame(InvitationStatus::Sent, $inv->fresh()->status);

        $this->actingAs($this->admin)
            ->post("/admin/sessions/{$this->session->id}/invitations/{$inv->id}/regenerate")
            ->assertRedirect();

        $inv->refresh();
        $this->assertNotSame($oldToken, $inv->token);
        $this->assertSame(InvitationStatus::Pending, $inv->status);

        $this->actingAs($this->admin)
            ->patch("/admin/sessions/{$this->session->id}/invitations/{$inv->id}/revoke")
            ->assertRedirect();

        $this->assertSame(InvitationStatus::Revoked, $inv->fresh()->status);
        $this->assertFalse($inv->fresh()->isUsable());

        $this->actingAs($this->admin)
            ->delete("/admin/sessions/{$this->session->id}/invitations/{$inv->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('session_invitations', ['id' => $inv->id]);
    }

    public function test_hr_can_invite_candidate_directly_with_auto_active_session_and_optional_email(): void
    {
        Mail::fake();
        $this->seed(TestModuleSeeder::class);

        $disc = TestModule::where('code', 'disc')->firstOrFail();

        $this->actingAs($this->admin)
            ->get('/admin/invitations/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Invitations/Create'));

        $this->actingAs($this->admin)
            ->post('/admin/invitations', [
                'name' => 'Farhan Nugroho',
                'email' => 'farhan@example.com',
                'phone' => '081355556666',
                'position' => 'UI/UX Designer',
                'expiry_preset' => '3d',
                'require_camera' => true,
                'anti_tab_switch' => true,
                'show_result_to_participant' => false,
                'send_email' => true,
                'modules' => [
                    ['test_module_id' => $disc->id, 'duration_minutes' => 15, 'min_score' => null],
                ],
            ])
            ->assertRedirect('/admin/invitations')
            ->assertSessionHas('created_invite_url');

        Mail::assertQueued(SessionInvitationMail::class, fn (SessionInvitationMail $mail): bool => $mail->hasTo('farhan@example.com'));

        $inv = SessionInvitation::where('email', 'farhan@example.com')->firstOrFail();
        $this->assertSame(InvitationStatus::Sent, $inv->status);
        $this->assertSame(TestSessionStatus::Active, $inv->session->status);
        $this->assertTrue($inv->session->isOpenNow());

        $this->actingAs($this->admin)
            ->get('/admin/invitations')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Invitations/Index')
                ->has('invitations.data', 1)
            );
    }
}
