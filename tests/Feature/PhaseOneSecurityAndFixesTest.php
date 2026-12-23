<?php

namespace Tests\Feature;

use App\Models\DiscAnswer;
use App\Models\FotoTes;
use App\Models\Nilai;
use App\Models\Nilai2;
use App\Models\PapiAnswer;
use App\Models\PengaturanTes;
use App\Models\Soal;
use App\Models\Soal2;
use App\Models\User;
use App\Services\ScoringService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhaseOneSecurityAndFixesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTestSchema();
    }

    private function createLegacyTestSchema(): void
    {
        Schema::dropAllTables();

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

        Schema::create('tbl_pengaturan_tes', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nama_tes', 50);
            $table->integer('waktu_12');
            $table->integer('waktu_2')->nullable();
            $table->integer('waktu_3')->nullable();
            $table->integer('waktu_4')->nullable();
            $table->integer('nilai_min');
            $table->text('peraturan');
        });

        Schema::create('tbl_soal', function (Blueprint $table): void {
            $table->increments('id_soal');
            $table->text('soal');
            $table->string('a', 500);
            $table->string('b', 500);
            $table->string('c', 500);
            $table->string('d', 500);
            $table->string('knc_jawaban', 30);
            $table->string('gambar', 100)->default('');
            $table->date('tanggal');
            $table->string('aktif', 1)->default('Y');
        });

        Schema::create('tbl_soal_2', function (Blueprint $table): void {
            $table->increments('id_soal');
            $table->text('soal');
            $table->string('a', 500);
            $table->string('b', 500);
            $table->string('c', 500);
            $table->string('knc_jawaban', 30)->default('');
            $table->string('gambar', 100)->default('');
            $table->date('tanggal');
            $table->string('aktif', 1)->default('Y');
            $table->integer('poin_a')->nullable();
            $table->integer('poin_b')->nullable();
            $table->integer('poin_c')->nullable();
        });

        Schema::create('tbl_nilai', function (Blueprint $table): void {
            $table->increments('id_nilai');
            $table->integer('id_user');
            $table->string('benar', 20);
            $table->string('salah', 20);
            $table->string('kosong', 20);
            $table->string('score', 20);
            $table->date('tanggal');
            $table->string('keterangan', 30);
            $table->string('waktu', 255)->nullable();
            $table->integer('wm1')->nullable();
            $table->integer('wm2')->nullable();
            $table->integer('wm3')->nullable();
            $table->integer('wm4')->nullable();
        });

        Schema::create('tbl_nilai_2', function (Blueprint $table): void {
            $table->increments('id_nilai');
            $table->integer('id_user');
            $table->string('benar', 20);
            $table->string('salah', 20);
            $table->string('kosong', 20);
            $table->string('score', 20);
            $table->date('tanggal');
            $table->string('keterangan', 30);
            $table->string('waktu', 255)->nullable();
        });

        Schema::create('tbl_foto_tes', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_user')->nullable();
            $table->string('foto_tes1')->nullable();
            $table->string('foto_tes2')->nullable();
            $table->string('foto_tes3')->nullable();
            $table->string('foto_tes4')->nullable();
        });

        Schema::create('disc_id_answer', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_user');
            $table->string('type')->nullable();
            $table->string('val')->nullable();
        });

        Schema::create('disc_id_results', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('value');
            $table->float('d');
            $table->float('i');
            $table->float('s');
            $table->float('c');
            $table->integer('line');
        });

        Schema::create('disc_id_patterns', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('type', 20)->nullable();
            $table->string('pattern', 50)->nullable();
            $table->string('behaviour', 255)->nullable();
            $table->text('jobs')->nullable();
            $table->text('description')->nullable();
        });

        Schema::create('papi_answer', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_user')->nullable();
            $table->string('val')->nullable();
        });
    }

    public function test_tes12_and_tes2_use_configured_durations_and_hide_answer_keys(): void
    {
        $peserta = User::create([
            'username' => 'peserta_tes',
            'password' => Hash::make('secret123'),
            'nama' => 'Peserta Tes',
            'statusaktif' => 'Y',
            'stat_tes' => '',
            'level' => 'Peserta',
        ]);

        PengaturanTes::create([
            'nama_tes' => 'Psikotes Rekrutmen 2026',
            'waktu_12' => 45,
            'waktu_2' => 35,
            'waktu_3' => 25,
            'waktu_4' => 20,
            'nilai_min' => 70,
            'peraturan' => 'Dilarang menyontek.',
        ]);

        Soal::create([
            'soal' => '1 + 1 = ?',
            'a' => '1',
            'b' => '2',
            'c' => '3',
            'd' => '4',
            'knc_jawaban' => 'B',
            'gambar' => '',
            'tanggal' => '2026-01-01',
            'aktif' => 'Y',
        ]);

        Soal2::create([
            'soal' => 'Pilihan sikap kerja?',
            'a' => 'Opsi A',
            'b' => 'Opsi B',
            'c' => 'Opsi C',
            'knc_jawaban' => '',
            'gambar' => '',
            'tanggal' => '2026-01-01',
            'aktif' => 'Y',
            'poin_a' => 3,
            'poin_b' => 2,
            'poin_c' => 1,
        ]);

        $this->actingAs($peserta)
            ->get('/tes12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Peserta/Tes12')
                ->where('waktuMenit', 45)
                ->missing('soal.0.knc_jawaban')
            );

        $this->actingAs($peserta)
            ->get('/tes2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Peserta/Tes2')
                ->where('waktuMenit', 35)
                ->missing('soal.0.poin_a')
                ->missing('soal.0.poin_b')
                ->missing('soal.0.poin_c')
            );
    }

    public function test_disc_scoring_returns_pattern_fields_and_ignores_neutral_as_dominant(): void
    {
        DB::table('disc_id_results')->insert([
            ['value' => 2, 'd' => 4.0, 'i' => -1.0, 's' => -1.0, 'c' => -1.0, 'line' => 1],
            ['value' => 0, 'd' => -1.0, 'i' => -1.0, 's' => -1.0, 'c' => -1.0, 'line' => 1],
            ['value' => 0, 'd' => -1.0, 'i' => -1.0, 's' => -1.0, 'c' => -1.0, 'line' => 2],
            ['value' => 2, 'd' => 4.0, 'i' => -1.0, 's' => -1.0, 'c' => -1.0, 'line' => 3],
            ['value' => 0, 'd' => -1.0, 'i' => -1.0, 's' => -1.0, 'c' => -1.0, 'line' => 3],
        ]);

        DB::table('disc_id_patterns')->insert([
            'id' => 2,
            'type' => 'D',
            'pattern' => 'Developer',
            'behaviour' => 'Tegas dan berorientasi hasil',
            'jobs' => 'Manajer Proyek, Pemimpin Tim',
            'description' => 'Cenderung fokus pada pencapaian target.',
        ]);

        DiscAnswer::create(['id_user' => 10, 'type' => 'm', 'val' => 'D']);
        DiscAnswer::create(['id_user' => 10, 'type' => 'm', 'val' => 'D']);

        $scoring = new ScoringService;
        $emptyResult = $scoring->getDiscResult(999);
        $this->assertFalse($emptyResult['hasData']);
        $this->assertNull($emptyResult['character']);

        $discResult = $scoring->getDiscResult(10);
        $this->assertTrue($discResult['hasData']);
        $this->assertSame('D', $discResult['highestKey']);
        $this->assertSame('Developer', $discResult['character']);
        $this->assertSame('Tegas dan berorientasi hasil', $discResult['behaviour']);
        $this->assertSame('Manajer Proyek, Pemimpin Tim', $discResult['jobs']);
    }

    public function test_save_admin_setting_prevents_idor_and_updates_only_authenticated_admin(): void
    {
        $admin = User::create([
            'username' => 'admin_utama',
            'password' => Hash::make('admin123'),
            'nama' => 'Admin Utama',
            'statusaktif' => 'Y',
            'stat_tes' => '',
            'level' => 'Admin',
        ]);

        $victim = User::create([
            'username' => 'peserta_korban',
            'password' => Hash::make('secret123'),
            'nama' => 'Korban',
            'statusaktif' => 'Y',
            'stat_tes' => '',
            'level' => 'Peserta',
        ]);

        $this->actingAs($admin)
            ->post('/saveAdminSetting', [
                'id_user' => $victim->id_user,
                'nama' => 'Admin Baru',
                'username' => 'admin_baru',
            ])
            ->assertRedirect();

        $this->assertSame('Korban', $victim->fresh()->nama);
        $this->assertSame('Admin Baru', $admin->fresh()->nama);
        $this->assertSame('admin_baru', $admin->fresh()->username);
    }

    public function test_hapus_hasil_resets_stat_tes_and_deletes_foto_tes(): void
    {
        $admin = User::create([
            'username' => 'admin_test',
            'password' => Hash::make('admin123'),
            'nama' => 'Admin',
            'statusaktif' => 'Y',
            'stat_tes' => '',
            'level' => 'Admin',
        ]);

        $peserta = User::create([
            'username' => 'peserta_selesai',
            'password' => Hash::make('secret123'),
            'nama' => 'Peserta Selesai',
            'statusaktif' => 'Y',
            'stat_tes' => 'Sudah',
            'level' => 'Peserta',
        ]);

        Nilai::create([
            'id_user' => $peserta->id_user,
            'benar' => '30',
            'salah' => '10',
            'kosong' => '0',
            'score' => '75.0',
            'tanggal' => '2026-01-01',
            'keterangan' => 'Lulus',
        ]);
        Nilai2::create([
            'id_user' => $peserta->id_user,
            'benar' => '0',
            'salah' => '0',
            'kosong' => '0',
            'score' => '25',
            'tanggal' => '2026-01-01',
            'keterangan' => '',
        ]);
        FotoTes::create(['id_user' => $peserta->id_user, 'foto_tes1' => 'dummy.jpg']);
        DiscAnswer::create(['id_user' => $peserta->id_user, 'type' => 'm', 'val' => 'D']);
        PapiAnswer::create(['id_user' => $peserta->id_user, 'val' => '1']);

        $this->actingAs($admin)
            ->post('/hapus-hasil', ['id_user' => $peserta->id_user])
            ->assertRedirect('/hasil-tes');

        $this->assertSame('', $peserta->fresh()->stat_tes);
        $this->assertSame(0, Nilai::where('id_user', $peserta->id_user)->count());
        $this->assertSame(0, FotoTes::where('id_user', $peserta->id_user)->count());
        $this->assertSame(0, DiscAnswer::where('id_user', $peserta->id_user)->count());
        $this->assertSame(0, PapiAnswer::where('id_user', $peserta->id_user)->count());
    }

    public function test_logout_requires_post_and_inactive_peserta_blocked_from_tes(): void
    {
        $inactivePeserta = User::create([
            'username' => 'peserta_nonaktif',
            'password' => Hash::make('secret123'),
            'nama' => 'Peserta Nonaktif',
            'statusaktif' => 'N',
            'stat_tes' => '',
            'level' => 'Peserta',
        ]);

        $this->actingAs($inactivePeserta)->get('/tes')->assertRedirect('/dashboard');
        $this->actingAs($inactivePeserta)->get('/hasil-papi')->assertRedirect('/dashboard');
        $this->actingAs($inactivePeserta)->get('/logout')->assertStatus(405);
        $this->actingAs($inactivePeserta)->post('/logout')->assertRedirect('/login');
    }

    public function test_simpan_foto_rejects_non_image_files(): void
    {
        $peserta = User::create([
            'username' => 'peserta_upload',
            'password' => Hash::make('secret123'),
            'nama' => 'Peserta Upload',
            'statusaktif' => 'Y',
            'stat_tes' => '',
            'level' => 'Peserta',
        ]);

        $fakePhpFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');

        $this->actingAs($peserta)
            ->post('/simpan-foto', ['webcam' => $fakePhpFile])
            ->assertSessionHasErrors('webcam');
    }
}
