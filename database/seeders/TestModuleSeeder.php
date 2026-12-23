<?php

namespace Database\Seeders;

use App\Models\TestModule;
use Illuminate\Database\Seeder;

class TestModuleSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            [
                'code' => 'tes1',
                'name' => 'Tes 1 — Kognitif & Penalaran',
                'description' => 'Tes pilihan ganda kognitif dari bank soal Tes 1 (tbl_soal).',
                'default_duration_minutes' => 30,
                'is_active' => true,
            ],
            [
                'code' => 'tes2',
                'name' => 'Tes 2 — Penilaian Berpoin',
                'description' => 'Tes pilihan ganda dengan bobot poin per opsi dari bank soal Tes 2 (tbl_soal_2).',
                'default_duration_minutes' => 30,
                'is_active' => true,
            ],
            [
                'code' => 'disc',
                'name' => 'Tes DISC — Profil Kepribadian',
                'description' => 'Tes kepribadian Dominance, Influence, Steadiness, dan Conscientiousness.',
                'default_duration_minutes' => 15,
                'is_active' => true,
            ],
            [
                'code' => 'papi',
                'name' => 'Tes PAPI Kostick — Gaya Kerja',
                'description' => 'Tes preferensi dan peran kerja berdasarkan 90 pasang pernyataan PAPI Kostick.',
                'default_duration_minutes' => 20,
                'is_active' => true,
            ],
        ];

        foreach ($modules as $module) {
            TestModule::updateOrCreate(
                ['code' => $module['code']],
                $module,
            );
        }
    }
}
