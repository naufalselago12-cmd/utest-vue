<?php

namespace App\Http\Controllers;

use App\Models\Nilai1View;
use App\Models\Nilai2View;
use App\Models\NilaiView;
use Inertia\Inertia;
use Inertia\Response;

class LaporanController extends Controller
{
    public function hasilTes(): Response
    {
        $nilai = NilaiView::where('stat_tes', 'Sudah')->get();

        return Inertia::render('Admin/Laporan/Index', [
            'type' => 'hasil_tes',
            'title' => 'Laporan Hasil Tes',
            'nilai' => $nilai,
        ]);
    }

    public function tes1(): Response
    {
        $nilai = Nilai1View::all();

        return Inertia::render('Admin/Laporan/Index', [
            'type' => 'tes1',
            'title' => 'Laporan Tes 1',
            'nilai' => $nilai,
        ]);
    }

    public function tes2(): Response
    {
        $nilai = Nilai2View::all();

        return Inertia::render('Admin/Laporan/Index', [
            'type' => 'tes2',
            'title' => 'Laporan Tes 2',
            'nilai' => $nilai,
        ]);
    }
}
