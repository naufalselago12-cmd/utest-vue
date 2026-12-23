<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttemptStatus;
use App\Http\Controllers\Controller;
use App\Models\AttemptModuleState;
use App\Models\TestAttempt;
use App\Models\TestSession;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SessionResultController extends Controller
{
    public function index(Request $request, TestSession $testSession): InertiaResponse
    {
        $testSession->load(['sessionModules.module']);

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $query = $testSession->attempts()
            ->with(['participant', 'moduleStates.sessionModule.module'])
            ->latest('id');

        if ($search !== '') {
            $query->whereHas('participant', function ($q) use ($search): void {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('posisi_dilamar', 'like', "%{$search}%");
            });
        }

        if ($status !== '' && AttemptStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $orderedModules = $testSession->sessionModules->map(fn ($sm): array => [
            'id' => $sm->id,
            'code' => $sm->module?->code,
            'name' => $sm->module?->name,
            'sort_order' => $sm->sort_order,
        ])->values()->all();

        $attempts = $query->paginate(20)->withQueryString()->through(function (TestAttempt $attempt) use ($orderedModules): array {
            $statesByModuleId = $attempt->moduleStates->keyBy('test_session_module_id');

            $moduleResults = [];
            foreach ($orderedModules as $mod) {
                /** @var AttemptModuleState|null $st */
                $st = $statesByModuleId->get($mod['id']);
                $moduleResults[$mod['id']] = $st ? [
                    'status' => $st->status->value,
                    'status_label' => $st->status->label(),
                    'score' => $st->score !== null ? (float) $st->score : null,
                    'passed' => $st->passed,
                    'display' => $this->formatModuleDisplay($st),
                ] : null;
            }

            return [
                'id' => $attempt->id,
                'status' => $attempt->status->value,
                'status_label' => $attempt->status->label(),
                'started_at' => $attempt->started_at?->toIso8601String(),
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                'participant' => [
                    'nama' => $attempt->participant?->nama ?: '-',
                    'email' => $attempt->participant?->email ?: '-',
                    'phone' => $attempt->participant?->phone,
                    'posisi_dilamar' => $attempt->participant?->posisi_dilamar,
                ],
                'modules' => $moduleResults,
            ];
        });

        $allAttemptsCount = $testSession->attempts()->count();
        $scoredCount = $testSession->attempts()->where('status', AttemptStatus::Scored)->count();
        $inProgressCount = $testSession->attempts()->where('status', AttemptStatus::InProgress)->count();

        return Inertia::render('Admin/Sessions/Results', [
            'session' => [
                'id' => $testSession->id,
                'title' => $testSession->title,
                'status_label' => $testSession->status->label(),
                'access_method_label' => $testSession->access_method->label(),
            ],
            'modules' => $orderedModules,
            'attempts' => $attempts,
            'stats' => [
                'total' => $allAttemptsCount,
                'scored' => $scoredCount,
                'in_progress' => $inProgressCount,
                'onboarding' => max(0, $allAttemptsCount - $scoredCount - $inProgressCount),
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function showAttempt(TestAttempt $testAttempt): InertiaResponse
    {
        $testAttempt->load([
            'session',
            'participant',
            'invitation',
            'moduleStates.sessionModule.module',
        ]);

        $verificationPhoto = ($testAttempt->webcam_photos ?? [])['verification'] ?? null;

        $moduleDetails = $testAttempt->moduleStates
            ->sortBy(fn (AttemptModuleState $st): int => $st->sessionModule?->sort_order ?? 0)
            ->map(fn (AttemptModuleState $st): array => [
                'id' => $st->id,
                'sort_order' => $st->sessionModule?->sort_order ?? 0,
                'code' => $st->sessionModule?->module?->code,
                'name' => $st->sessionModule?->module?->name,
                'duration_minutes' => $st->sessionModule?->duration_minutes ?? 0,
                'min_score' => $st->sessionModule?->min_score !== null ? (float) $st->sessionModule->min_score : null,
                'status' => $st->status->value,
                'status_label' => $st->status->label(),
                'started_at' => $st->started_at?->toIso8601String(),
                'submitted_at' => $st->submitted_at?->toIso8601String(),
                'score' => $st->score !== null ? (float) $st->score : null,
                'passed' => $st->passed,
                'summary' => $st->result_summary ?? [],
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Attempts/Show', [
            'attempt' => [
                'id' => $testAttempt->id,
                'status' => $testAttempt->status->value,
                'status_label' => $testAttempt->status->label(),
                'consented_at' => $testAttempt->consented_at?->toIso8601String(),
                'started_at' => $testAttempt->started_at?->toIso8601String(),
                'submitted_at' => $testAttempt->submitted_at?->toIso8601String(),
                'ip_address' => $testAttempt->ip_address,
                'verification_photo_url' => $verificationPhoto ? "/assets/fotowebcam/{$verificationPhoto}" : null,
                'session' => [
                    'id' => $testAttempt->session->id,
                    'title' => $testAttempt->session->title,
                ],
                'participant' => [
                    'nama' => $testAttempt->participant?->nama ?: '-',
                    'email' => $testAttempt->participant?->email ?: '-',
                    'phone' => $testAttempt->participant?->phone,
                    'tgl_lahir' => $testAttempt->participant?->tgl_lahir?->format('Y-m-d'),
                    'jk' => $testAttempt->participant?->jk,
                    'pendidikan' => $testAttempt->participant?->pendidikan,
                    'posisi_dilamar' => $testAttempt->participant?->posisi_dilamar,
                    'alamat' => $testAttempt->participant?->alamat,
                ],
                'modules' => $moduleDetails,
            ],
        ]);
    }

    public function exportCsv(TestSession $testSession): StreamedResponse
    {
        $testSession->load(['sessionModules.module']);
        $orderedModules = $testSession->sessionModules;
        $attempts = $testSession->attempts()
            ->with(['participant', 'moduleStates.sessionModule.module'])
            ->orderBy('id')
            ->get();

        $filename = 'hasil-sesi-'.$testSession->id.'.csv';

        return response()->streamDownload(function () use ($orderedModules, $attempts): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            $headers = ['Nama', 'Email', 'Telepon', 'Posisi Dilamar', 'Status', 'Mulai', 'Selesai'];
            foreach ($orderedModules as $sm) {
                $headers[] = $sm->module?->name ?? "Modul {$sm->sort_order}";
            }
            fputcsv($handle, $headers);

            foreach ($attempts as $attempt) {
                $statesByMod = $attempt->moduleStates->keyBy('test_session_module_id');
                $row = [
                    $attempt->participant?->nama ?? '',
                    $attempt->participant?->email ?? '',
                    $attempt->participant?->phone ?? '',
                    $attempt->participant?->posisi_dilamar ?? '',
                    $attempt->status->label(),
                    $attempt->started_at?->format('Y-m-d H:i:s') ?? '',
                    $attempt->submitted_at?->format('Y-m-d H:i:s') ?? '',
                ];

                foreach ($orderedModules as $sm) {
                    /** @var AttemptModuleState|null $st */
                    $st = $statesByMod->get($sm->id);
                    $row[] = $st ? $this->formatModuleDisplay($st) : '-';
                }

                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function formatModuleDisplay(AttemptModuleState $state): string
    {
        if (! $state->status->isFinished()) {
            return $state->status->label();
        }

        $summary = $state->result_summary ?? [];
        $type = $summary['type'] ?? $state->sessionModule?->module?->code;

        if ($type === 'disc') {
            $key = $summary['dominant_key'] ?? '-';
            $name = $summary['dominant_name'] ?? '';

            return trim("{$key} ({$name})");
        }

        if ($type === 'papi') {
            $top = array_keys((array) ($summary['top_traits'] ?? []));

            return $top !== [] ? 'Top: '.implode(', ', $top) : 'Selesai';
        }

        if ($state->score !== null) {
            $scoreText = number_format((float) $state->score, 1);
            if ($state->passed === true) {
                return "{$scoreText} (Lulus)";
            }
            if ($state->passed === false) {
                return "{$scoreText} (Tidak Lulus)";
            }

            return $scoreText;
        }

        return $state->status->label();
    }
}
