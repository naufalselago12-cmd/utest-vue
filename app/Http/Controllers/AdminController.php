<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAdminSettingRequest;
use App\Http\Requests\SavePengaturanTesRequest;
use App\Http\Requests\SaveSoalRequest;
use App\Models\DiscAnswer;
use App\Models\FotoTes;
use App\Models\Nilai;
use App\Models\Nilai1View;
use App\Models\Nilai2;
use App\Models\Nilai2View;
use App\Models\NilaiView;
use App\Models\PapiAnswer;
use App\Models\PengaturanTes;
use App\Models\Soal;
use App\Models\Soal2;
use App\Models\User;
use App\Services\ScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AdminController extends Controller
{
    public function index(): InertiaResponse
    {
        $paktif = User::where('statusaktif', 'Y')->where('level', 'Peserta')->count();
        $ptidakaktif = User::where('statusaktif', 'N')->where('level', 'Peserta')->count();
        $ptotal = User::where('level', 'Peserta')->count();

        $lulusCount = NilaiView::where('stat_tes', 'Sudah')->where('keterangan', 'Lulus')->count();
        $tidakLulusCount = NilaiView::where('stat_tes', 'Sudah')->where('keterangan', '!=', 'Lulus')->count();
        $recentResults = NilaiView::where('stat_tes', 'Sudah')
            ->orderByDesc('tanggal')
            ->limit(5)
            ->get(['id_user', 'username', 'nama', 'score', 'keterangan', 'tanggal']);

        return Inertia::render('Admin/Dashboard', compact(
            'paktif',
            'ptidakaktif',
            'ptotal',
            'lulusCount',
            'tidakLulusCount',
            'recentResults',
        ));
    }

    public function saveAdminSetting(SaveAdminSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $dataUpdate = [
            'nama' => $validated['nama'],
            'username' => $validated['username'],
        ];

        if (! empty($validated['password'])) {
            $dataUpdate['password'] = Hash::make($validated['password']);
        }

        User::where('id_user', Auth::id())->update($dataUpdate);

        return redirect()->back()->with('success', 'update');
    }

    public function kelolaSoal12(): InertiaResponse
    {
        return $this->renderKelolaSoal(1);
    }

    public function kelolaSoal2(): InertiaResponse
    {
        return $this->renderKelolaSoal(2);
    }

    private function renderKelolaSoal(int $sPage): InertiaResponse
    {
        $model = $this->soalModel((string) $sPage);

        return Inertia::render('Admin/KelolaSoal/Index', [
            'sPage' => $sPage,
            'soal' => $model::all(),
        ]);
    }

    /**
     * @return class-string<Soal|Soal2>
     */
    private function soalModel(string $page): string
    {
        return $page === '2' ? Soal2::class : Soal::class;
    }

    public function soalActivation(Request $request): RedirectResponse
    {
        $idSoal = $request->input('id_soal');
        $statusaktif = $request->input('statusaktif');
        $status = $statusaktif === 'Aktif' ? 'Y' : ($statusaktif === 'Tidak Aktif' ? 'N' : '');
        $page = $request->query('s');

        if ((string) $page === '1') {
            Soal::where('id_soal', $idSoal)->update(['aktif' => $status]);
        } elseif ((string) $page === '2') {
            Soal2::where('id_soal', $idSoal)->update(['aktif' => $status]);
        }

        return redirect()->back()->with('success', 'update');
    }

    public function detailSoal(Request $request): InertiaResponse
    {
        $soal = (string) $request->query('s');
        $idSoal = $request->query('i');
        $s_page = $soal === '2' ? 2 : 1;
        $soalData = $s_page === 1
            ? Soal::where('id_soal', $idSoal)->first()
            : Soal2::where('id_soal', $idSoal)->first();

        return Inertia::render('Admin/KelolaSoal/Detail', [
            'sPage' => $s_page,
            'soalData' => $soalData,
        ]);
    }

    public function tambahSoal(Request $request): InertiaResponse
    {
        $soal = (string) $request->query('s');
        $s_page = $soal === '2' ? 2 : 1;

        return Inertia::render('Admin/KelolaSoal/Form', [
            'mode' => 'create',
            'sPage' => $s_page,
            'soalData' => null,
        ]);
    }

    public function editSoal(Request $request): InertiaResponse
    {
        $soal = (string) $request->query('s');
        $idSoal = $request->query('i');
        $s_page = $soal === '2' ? 2 : 1;
        $soalData = $s_page === 1
            ? Soal::where('id_soal', $idSoal)->first()
            : Soal2::where('id_soal', $idSoal)->first();

        return Inertia::render('Admin/KelolaSoal/Form', [
            'mode' => 'edit',
            'sPage' => $s_page,
            'soalData' => $soalData,
        ]);
    }

    public function actTambahSoal(SaveSoalRequest $request): RedirectResponse
    {
        $page = (string) $request->query('s');
        $dataInsert = $this->buildSoalPayload($request, $page, false);
        $model = $this->soalModel($page);
        $model::create($dataInsert);

        return redirect($page === '2' ? '/kelola-soal-2' : '/kelola-soal-12')->with('success', 'insert');
    }

    public function actEditSoal(SaveSoalRequest $request): RedirectResponse
    {
        $page = (string) $request->query('s');
        $dataUpdate = $this->buildSoalPayload($request, $page, true);
        $model = $this->soalModel($page);
        $model::where('id_soal', $request->input('id_soal'))->update($dataUpdate);

        return redirect($page === '2' ? '/kelola-soal-2' : '/kelola-soal-12')->with('success', 'update_soal');
    }

    private function buildSoalPayload(SaveSoalRequest $request, string $page, bool $isUpdate): array
    {
        $validated = $request->validated();
        $payload = [
            'soal' => $validated['soal'],
            'a' => $validated['a'],
            'b' => $validated['b'],
            'c' => $validated['c'],
            'tanggal' => date('Y-m-d'),
        ];

        if ($page === '2') {
            $payload['poin_a'] = $validated['poin_a'];
            $payload['poin_b'] = $validated['poin_b'];
            $payload['poin_c'] = $validated['poin_c'];
            if (! $isUpdate) {
                $payload['knc_jawaban'] = '';
            }
        } else {
            $payload['d'] = $validated['d'];
            $payload['knc_jawaban'] = $validated['knc_jawaban'];
        }

        if ($request->hasFile('file-0')) {
            $file = $request->file('file-0');
            $ext = $file->extension() ?: 'jpg';
            $fileName = time().'-'.Str::random(10).'.'.$ext;
            $file->move(public_path('assets/foto'), $fileName);
            $payload['gambar'] = $fileName;
        } elseif (! $isUpdate) {
            $payload['gambar'] = '';
        }

        return $payload;
    }

    public function hapusSoal(Request $request): RedirectResponse
    {
        $idSoal = $request->input('id_soal');
        $page = (string) $request->query('s');

        if ($page === '1') {
            Soal::where('id_soal', $idSoal)->delete();
        } elseif ($page === '2') {
            Soal2::where('id_soal', $idSoal)->delete();
        }

        return redirect()->back()->with('success', 'delete');
    }

    public function daftarPeserta(): InertiaResponse
    {
        $users = User::where('level', 'Peserta')->get();

        return Inertia::render('Admin/DaftarPeserta', compact('users'));
    }

    public function getPesertaById(Request $request): JsonResponse
    {
        $data = User::where('id_user', $request->input('id'))->get();

        return response()->json($data);
    }

    public function actActivation(Request $request): RedirectResponse
    {
        $idUser = $request->input('id_user');
        $statusaktif = $request->input('statusaktif');
        $status = $statusaktif === 'Aktif' ? 'Y' : ($statusaktif === 'Tidak Aktif' ? 'N' : '');

        User::where('id_user', $idUser)->update(['statusaktif' => $status]);

        return redirect('/daftar-peserta')->with('success', 'update');
    }

    public function bulkActivation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'status' => ['required', 'in:Y,N'],
        ]);

        User::where('level', 'Peserta')
            ->whereIn('id_user', $data['ids'])
            ->update(['statusaktif' => $data['status']]);

        return redirect('/daftar-peserta')->with('success', 'update');
    }

    public function hapusPeserta(Request $request): RedirectResponse
    {
        $idUser = (int) $request->input('id_user');

        DB::transaction(function () use ($idUser): void {
            $this->purgeUserExamData($idUser);
            User::where('level', 'Peserta')->where('id_user', $idUser)->delete();
        });

        return redirect('/daftar-peserta')->with('success', 'delete');
    }

    public function hasilTes(): InertiaResponse
    {
        $wmTotals = Nilai1View::selectRaw('id_user, COALESCE(wm1,0)+COALESCE(wm2,0)+COALESCE(wm3,0)+COALESCE(wm4,0) as total_wm')
            ->pluck('total_wm', 'id_user');

        $nilai = NilaiView::where('stat_tes', 'Sudah')->get()->map(function ($row) use ($wmTotals) {
            $row->tab_switches = (int) ($wmTotals[$row->id_user] ?? 0);

            return $row;
        });

        return Inertia::render('Admin/HasilTes', compact('nilai'));
    }

    public function hapusHasil(Request $request): RedirectResponse
    {
        $idUser = (int) $request->input('id_user');

        DB::transaction(function () use ($idUser): void {
            $this->purgeUserExamData($idUser);
            User::where('id_user', $idUser)->update(['stat_tes' => '']);
        });

        return redirect('/hasil-tes')->with('success', 'delete');
    }

    private function purgeUserExamData(int $idUser): void
    {
        $fotos = FotoTes::where('id_user', $idUser)->get();
        foreach ($fotos as $foto) {
            foreach (['foto_tes1', 'foto_tes2', 'foto_tes3', 'foto_tes4'] as $col) {
                $fileName = $foto->{$col};
                if (! empty($fileName)) {
                    $path = public_path('assets/fotowebcam/'.basename($fileName));
                    if (File::exists($path)) {
                        File::delete($path);
                    }
                }
            }
        }

        FotoTes::where('id_user', $idUser)->delete();
        Nilai::where('id_user', $idUser)->delete();
        Nilai2::where('id_user', $idUser)->delete();
        DiscAnswer::where('id_user', $idUser)->delete();
        PapiAnswer::where('id_user', $idUser)->delete();
    }

    public function pengaturanTes(): InertiaResponse
    {
        $pengaturan = PengaturanTes::first();

        return Inertia::render('Admin/PengaturanTes', [
            'pengaturan' => $pengaturan,
        ]);
    }

    public function saveTes(SavePengaturanTesRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        PengaturanTes::where('id', 1)->update([
            'nilai_min' => $validated['nilai_minimum'],
            'nama_tes' => $validated['nama_tes'],
            'peraturan' => $validated['peraturan'] ?? '',
            'waktu_12' => $validated['waktu_12'],
            'waktu_2' => $validated['waktu_2'],
            'waktu_3' => $validated['waktu_3'],
            'waktu_4' => $validated['waktu_4'],
        ]);

        return redirect()->back()->with('success', 'update');
    }

    public function lihatHasil12(Request $request, ScoringService $scoring): InertiaResponse
    {
        $idUser = (int) $request->query('is');

        $dataFoto = FotoTes::where('id_user', $idUser)->get();
        $dataTes1 = Nilai1View::where('id_user', $idUser)->get();
        $dataTes2 = Nilai2View::where('id_user', $idUser)->get();
        $discData = $scoring->getDiscResult($idUser);
        $papiData = $scoring->getPapiResult($idUser);

        return Inertia::render('Admin/LihatHasil12', [
            'dataFoto' => $dataFoto,
            'dataTes1' => $dataTes1,
            'dataTes2' => $dataTes2,
            'disc' => $discData,
            'papiRows' => $papiData['rows'] ?? [],
        ]);
    }
}
