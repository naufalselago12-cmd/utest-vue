<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\DiscAnswer;
use App\Models\DiscPersonality;
use App\Models\FotoTes;
use App\Models\Nilai;
use App\Models\Nilai1View;
use App\Models\Nilai2;
use App\Models\Nilai2View;
use App\Models\PapiAnswer;
use App\Models\PapiQuestion;
use App\Models\PengaturanTes;
use App\Models\Soal;
use App\Models\Soal2;
use App\Models\User;
use App\Services\ScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PesertaController extends Controller
{
    public function index(): InertiaResponse
    {
        $user = Auth::user();

        return Inertia::render('Peserta/Dashboard', [
            'user' => [
                'nama' => $user->nama ?? $user->username,
                'username' => $user->username,
                'statusaktif' => $user->statusaktif,
                'stat_tes' => $user->stat_tes,
            ],
        ]);
    }

    public function fotoDiri(Request $request): InertiaResponse|RedirectResponse
    {
        $user = Auth::user();
        if ($user->statusaktif === 'N') {
            return redirect('/dashboard');
        }

        if (FotoTes::where('id_user', $user->id_user)->count() === 0) {
            FotoTes::create(['id_user' => $user->id_user]);
        }

        return Inertia::render('Peserta/FotoDiri', [
            't' => $request->query('t'),
            'h' => $request->query('h'),
            'i' => $request->query('i'),
            's' => $request->query('s'),
            'wm' => $request->query('wm'),
        ]);
    }

    public function simpanFoto(Request $request): Response
    {
        $request->validate([
            'webcam' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = Auth::user();
        $file = $request->file('webcam');
        $ext = $file->extension() ?: 'jpg';
        $fileName = $user->id_user.'-'.time().'.'.$ext;
        $file->move(public_path('assets/fotowebcam'), $fileName);

        return response($fileName, 200);
    }

    public function simpanFotoDb(Request $request): Response
    {
        $validated = $request->validate([
            'foto' => ['required', 'string', 'max:255'],
        ]);

        $user = Auth::user();
        $page = (string) $request->query('t');
        $foto = basename($validated['foto']);

        $columnMap = [
            '1' => 'foto_tes1',
            '2' => 'foto_tes2',
            '3' => 'foto_tes3',
            '4' => 'foto_tes4',
        ];

        if (isset($columnMap[$page])) {
            FotoTes::where('id_user', $user->id_user)->update([
                $columnMap[$page] => $foto,
            ]);
        }

        return response('success', 200);
    }

    public function profile(): InertiaResponse
    {
        $user = User::where('id_user', Auth::id())->first();

        return Inertia::render('Peserta/Profile', [
            'profile' => $user,
        ]);
    }

    public function setProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        User::where('id_user', Auth::id())->update([
            'username' => $validated['username'],
            'nama' => $validated['nama'],
            'tgl_lahir' => $validated['tgl_lahir'] ?? '',
            'jk' => $validated['jenis_kelamin'] ?? '',
            'email' => $validated['email'] ?? '',
            'telp' => $validated['no_telepon'] ?? '',
            'alamat' => $validated['alamat'] ?? '',
        ]);

        return redirect('/profile-p')->with('success', 'update');
    }

    public function tes(): InertiaResponse|RedirectResponse
    {
        $user = Auth::user();
        if ($user->statusaktif === 'N') {
            return redirect('/dashboard');
        }

        $jml_soal = Soal::where('aktif', 'Y')->count();
        $pengaturan = PengaturanTes::first();
        $sudahTes = Nilai::where('id_user', $user->id_user)->count();

        return Inertia::render('Peserta/Tes', [
            'jmlSoal' => $jml_soal,
            'pengaturan' => $pengaturan,
            'sudahTes' => $sudahTes,
        ]);
    }

    public function tes12(): InertiaResponse|RedirectResponse
    {
        $user = Auth::user();
        if ($user->statusaktif === 'N') {
            return redirect('/dashboard');
        }

        $pengaturan = PengaturanTes::first();
        $nilai = Nilai::where('id_user', $user->id_user)->first();
        $soal = Soal::select(['id_soal', 'soal', 'a', 'b', 'c', 'd', 'gambar'])
            ->where('aktif', 'Y')
            ->inRandomOrder()
            ->get();

        return Inertia::render('Peserta/Tes12', [
            'waktuMenit' => (int) ($pengaturan?->waktu_12 ?? 60),
            'nilai' => $nilai,
            'soal' => $soal,
        ]);
    }

    public function tes2(Request $request): InertiaResponse|RedirectResponse|Response
    {
        $user = Auth::user();
        if ($user->statusaktif === 'N') {
            return redirect('/dashboard');
        }

        if ($request->filled('h') || $request->filled('wm')) {
            session([
                'waktu' => $request->query('h', 0).':'.$request->query('i', 0).':'.$request->query('s', 0),
                'wm1' => $request->query('wm', 0),
            ]);
        }

        if ($request->isMethod('post')) {
            session([
                'pilihan' => $request->input('pilihan', []),
                'id_soal' => $request->input('id', []),
                'jumlah' => $request->input('jumlah', 0),
            ]);

            if ($request->ajax()) {
                return response('ok', 200);
            }
        }

        $pengaturan = PengaturanTes::first();
        $nilai = Nilai2::where('id_user', $user->id_user)->first();
        $soal = Soal2::select(['id_soal', 'soal', 'a', 'b', 'c', 'gambar'])
            ->where('aktif', 'Y')
            ->inRandomOrder()
            ->get();

        return Inertia::render('Peserta/Tes2', [
            'waktuMenit' => (int) ($pengaturan?->waktu_2 ?? $pengaturan?->waktu_12 ?? 60),
            'nilai' => $nilai,
            'soal' => $soal,
        ]);
    }

    public function disc(Request $request): InertiaResponse|RedirectResponse|Response
    {
        $user = Auth::user();
        if ($user->statusaktif === 'N') {
            return redirect('/dashboard');
        }

        if ($request->filled('h') || $request->filled('wm')) {
            session([
                'waktu2' => $request->query('h', 0).':'.$request->query('i', 0).':'.$request->query('s', 0),
                'wm2' => $request->query('wm', 0),
            ]);
        }

        if ($request->isMethod('post')) {
            session([
                'pilihan2' => $request->input('pilihan2', []),
                'id_soal2' => $request->input('id2', []),
                'jumlah2' => $request->input('jumlah2', 0),
            ]);

            if ($request->ajax()) {
                return response('ok', 200);
            }
        }

        $cekF = DiscAnswer::where('id_user', $user->id_user)->count();
        $pengaturan = PengaturanTes::first();
        $raw = DiscPersonality::orderBy('no', 'asc')->get();

        $grouped = [];
        foreach ($raw as $row) {
            $grouped[$row->no][] = $row;
        }
        $grouped = array_values($grouped);
        if (! $request->query('dbg')) {
            shuffle($grouped);
        }
        foreach ($grouped as &$group) {
            if (! $request->query('dbg')) {
                shuffle($group);
            }
        }
        unset($group);

        return Inertia::render('Peserta/Disc', [
            'cekF' => $cekF,
            'waktuMenit' => (int) ($pengaturan?->waktu_3 ?? $pengaturan?->waktu_12 ?? 60),
            'groups' => $grouped,
        ]);
    }

    public function papi(Request $request): InertiaResponse|RedirectResponse
    {
        $user = Auth::user();
        if ($user->statusaktif === 'N') {
            return redirect('/dashboard');
        }

        if ($request->filled('h') || $request->filled('wm')) {
            session([
                'waktu3' => $request->query('h', 0).':'.$request->query('i', 0).':'.$request->query('s', 0),
                'wm3' => $request->query('wm', 0),
            ]);
        }

        $cekF = PapiAnswer::where('id_user', $user->id_user)->count();
        $pengaturan = PengaturanTes::first();
        $questions = PapiQuestion::inRandomOrder()->get();
        $numPerPage = 5;

        return Inertia::render('Peserta/Papi', [
            'cekF' => $cekF,
            'waktuMenit' => (int) ($pengaturan?->waktu_4 ?? $pengaturan?->waktu_12 ?? 60),
            'questions' => $questions,
            'numPerPage' => $numPerPage,
        ]);
    }

    public function saveDisc(Request $request): Response
    {
        $idUser = Auth::id();
        $l = $request->input('l', []);
        $m = $request->input('m', []);

        if (DiscAnswer::where('id_user', $idUser)->count() < 1) {
            foreach ($l as $value) {
                DiscAnswer::create(['id_user' => $idUser, 'type' => 'l', 'val' => $value]);
            }
            foreach ($m as $value) {
                DiscAnswer::create(['id_user' => $idUser, 'type' => 'm', 'val' => $value]);
            }

            return response('unfinish', 200);
        }

        return response('finished', 200);
    }

    public function savePapi(Request $request): Response
    {
        $idUser = Auth::id();
        $d = $request->input('d', []);

        if (PapiAnswer::where('id_user', $idUser)->count() < 1) {
            foreach ($d as $value) {
                PapiAnswer::create(['id_user' => $idUser, 'val' => $value]);
            }

            return response('unfinish', 200);
        }

        return response('finished', 200);
    }

    public function jawaban(Request $request): InertiaResponse
    {
        $idUser = Auth::id();
        $tglSekarang = date('Y-m-d');
        $pengaturan = PengaturanTes::first();
        $nilaiMin = $pengaturan ? (int) $pengaturan->nilai_min : 60;

        // Tes 1 Scoring & Save
        if (session()->has('pilihan') && session()->has('id_soal') && session()->has('jumlah')) {
            $pilihan = session('pilihan', []);
            $idSoal = session('id_soal', []);
            $jumlah = (int) session('jumlah', 0);

            $benar = 0;
            $salah = 0;
            $kosong = 0;

            $soalMap = Soal::whereIn('id_soal', $idSoal)->pluck('knc_jawaban', 'id_soal');
            for ($i = 0; $i < $jumlah; $i++) {
                $nomor = $idSoal[$i] ?? null;
                if ($nomor === null || empty($pilihan[$nomor])) {
                    $kosong++;
                } else {
                    $jawaban = $pilihan[$nomor];
                    if (isset($soalMap[$nomor]) && strcasecmp($soalMap[$nomor], $jawaban) === 0) {
                        $benar++;
                    } else {
                        $salah++;
                    }
                }
            }

            $jumlahSoalAktif = max(1, Soal::where('aktif', 'Y')->count());
            $score = 100 / $jumlahSoalAktif * $benar;
            $hasil = number_format($score, 1);

            if (Nilai::where('id_user', $idUser)->count() < 1) {
                $ketLulus = $hasil >= $nilaiMin ? 'Lulus' : 'Tidak Lulus';
                User::where('id_user', $idUser)->update(['stat_tes' => 'Sudah']);

                Nilai::create([
                    'id_user' => $idUser,
                    'benar' => (string) $benar,
                    'salah' => (string) $salah,
                    'kosong' => (string) $kosong,
                    'score' => (string) $hasil,
                    'tanggal' => $tglSekarang,
                    'keterangan' => $ketLulus,
                    'waktu' => session('waktu', ''),
                    'wm1' => (int) session('wm1', 0),
                    'wm2' => (int) session('wm2', 0),
                    'wm3' => (int) session('wm3', 0),
                    'wm4' => (int) $request->query('wm', 0),
                ]);
            }
        }

        // Tes 2 Scoring & Save
        if (session()->has('pilihan2') && session()->has('id_soal2') && session()->has('jumlah2')) {
            $pilihan2 = session('pilihan2', []);
            $idSoal2 = session('id_soal2', []);
            $jumlah2 = (int) session('jumlah2', 0);

            $benar2 = 0;
            $salah2 = 0;
            $kosong2 = 0;
            $hasil2 = 0;

            $soal2Map = Soal2::whereIn('id_soal', $idSoal2)->get()->keyBy('id_soal');
            for ($i = 0; $i < $jumlah2; $i++) {
                $nomor = $idSoal2[$i] ?? null;
                if ($nomor === null || empty($pilihan2[$nomor])) {
                    $kosong2++;
                } else {
                    $jawaban = $pilihan2[$nomor];
                    $soalRow = $soal2Map[$nomor] ?? null;
                    if ($soalRow) {
                        if ($jawaban === 'A') {
                            $hasil2 += (int) $soalRow->poin_a;
                        } elseif ($jawaban === 'B') {
                            $hasil2 += (int) $soalRow->poin_b;
                        } elseif ($jawaban === 'C') {
                            $hasil2 += (int) $soalRow->poin_c;
                        }
                    }
                }
            }

            if (Nilai2::where('id_user', $idUser)->count() < 1) {
                User::where('id_user', $idUser)->update(['stat_tes' => 'Sudah']);

                Nilai2::create([
                    'id_user' => $idUser,
                    'benar' => (string) $benar2,
                    'salah' => (string) $salah2,
                    'kosong' => (string) $kosong2,
                    'score' => (string) $hasil2,
                    'tanggal' => $tglSekarang,
                    'keterangan' => '',
                    'waktu' => session('waktu2', ''),
                ]);
            }
        }

        return Inertia::render('Peserta/Jawaban');
    }

    public function hasilDisc(ScoringService $scoring): InertiaResponse|RedirectResponse
    {
        $user = Auth::user();
        if ($user->statusaktif === 'N') {
            return redirect('/dashboard');
        }

        $dataTes1 = Nilai1View::where('id_user', $user->id_user)->get();
        $dataTes2 = Nilai2View::where('id_user', $user->id_user)->get();
        $disc = $scoring->getDiscResult($user->id_user);

        return Inertia::render('Peserta/HasilDisc', [
            'dataTes1' => $dataTes1,
            'dataTes2' => $dataTes2,
            'disc' => $disc,
        ]);
    }

    public function hasilPapi(ScoringService $scoring): InertiaResponse|RedirectResponse
    {
        $user = Auth::user();
        if ($user->statusaktif === 'N') {
            return redirect('/dashboard');
        }

        $papi = $scoring->getPapiResult($user->id_user);

        return Inertia::render('Peserta/HasilPapi', [
            'rows' => $papi['rows'] ?? [],
        ]);
    }
}
