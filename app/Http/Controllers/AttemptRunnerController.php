<?php

namespace App\Http\Controllers;

use App\Enums\AttemptStatus;
use App\Enums\ModuleStatus;
use App\Models\AttemptModuleState;
use App\Models\DiscPersonality;
use App\Models\PapiQuestion;
use App\Models\Soal;
use App\Models\Soal2;
use App\Models\TestAttempt;
use App\Services\AttemptScoringService;
use App\Services\ParticipantAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AttemptRunnerController extends Controller
{
    public function __construct(
        private readonly AttemptScoringService $scoringService,
        private readonly ParticipantAccessService $accessService,
    ) {}

    public function startModule(Request $request, AttemptModuleState $moduleState): RedirectResponse
    {
        $attempt = $this->getAttempt($request);
        $this->ensureBelongsToAttempt($attempt, $moduleState);

        if ($attempt->status->isFinished()) {
            return redirect('/sesi/selesai');
        }

        if ($moduleState->status->isFinished()) {
            return redirect('/sesi/kerjakan');
        }

        if ($attempt->status === AttemptStatus::Consented) {
            $attempt->update([
                'status' => AttemptStatus::InProgress,
                'started_at' => $attempt->started_at ?? now(),
            ]);
        }

        if ($moduleState->status === ModuleStatus::Pending) {
            $duration = max(1, (int) ($moduleState->sessionModule?->duration_minutes ?? 30));
            $moduleState->update([
                'status' => ModuleStatus::InProgress,
                'started_at' => now(),
                'ends_at' => now()->addMinutes($duration),
            ]);
        }

        return redirect("/sesi/modul/{$moduleState->id}");
    }

    public function showModule(Request $request, AttemptModuleState $moduleState): InertiaResponse|RedirectResponse
    {
        $attempt = $this->getAttempt($request);
        $this->ensureBelongsToAttempt($attempt, $moduleState);

        if ($attempt->status->isFinished()) {
            return redirect('/sesi/selesai');
        }

        if ($moduleState->status->isFinished()) {
            return redirect('/sesi/kerjakan');
        }

        if ($moduleState->status === ModuleStatus::Pending) {
            return $this->startModule($request, $moduleState);
        }

        if ($moduleState->isExpired()) {
            $moduleState->update([
                'status' => ModuleStatus::TimedOut,
                'submitted_at' => now(),
            ]);
            $this->scoringService->scoreModuleState($moduleState);

            return $this->redirectAfterModuleFinish($attempt);
        }

        $moduleState->loadMissing('sessionModule.module');
        $moduleCode = (string) $moduleState->sessionModule?->module?->code;
        $rules = $attempt->session->rules ?? [];

        return Inertia::render('Participant/ModuleRunner', [
            'sessionTitle' => $attempt->session->title,
            'participantName' => $attempt->participant->nama,
            'antiTabSwitch' => (bool) ($rules['anti_tab_switch'] ?? false),
            'moduleState' => [
                'id' => $moduleState->id,
                'code' => $moduleCode,
                'name' => $moduleState->sessionModule?->module?->name,
                'sort_order' => $moduleState->sessionModule?->sort_order ?? 1,
                'duration_minutes' => $moduleState->sessionModule?->duration_minutes ?? 30,
                'remaining_seconds' => $moduleState->remainingSeconds(),
                'answers' => $moduleState->answers ?? (object) [],
            ],
            'questions' => $this->loadQuestionsForModule($moduleCode),
        ]);
    }

    public function autosave(Request $request, AttemptModuleState $moduleState): JsonResponse
    {
        $attempt = $this->getAttempt($request);
        $this->ensureBelongsToAttempt($attempt, $moduleState);

        if ($attempt->status->isFinished() || $moduleState->status->isFinished()) {
            return response()->json(['status' => 'locked'], 409);
        }

        $validated = $request->validate([
            'answers' => ['required', 'array'],
        ]);

        $moduleState->update([
            'answers' => $validated['answers'],
        ]);

        return response()->json([
            'status' => 'saved',
            'remaining_seconds' => $moduleState->remainingSeconds(),
        ]);
    }

    public function submitModule(Request $request, AttemptModuleState $moduleState): RedirectResponse
    {
        $attempt = $this->getAttempt($request);
        $this->ensureBelongsToAttempt($attempt, $moduleState);

        if ($attempt->status->isFinished()) {
            return redirect('/sesi/selesai');
        }

        if (! $moduleState->status->isFinished()) {
            $answers = $request->has('answers') && is_array($request->input('answers'))
                ? $request->input('answers')
                : ($moduleState->answers ?? []);

            $isTimedOut = $request->boolean('timed_out') || $moduleState->isExpired();

            $moduleState->update([
                'answers' => $answers,
                'status' => $isTimedOut ? ModuleStatus::TimedOut : ModuleStatus::Completed,
                'submitted_at' => now(),
            ]);

            $this->scoringService->scoreModuleState($moduleState);
        }

        return $this->redirectAfterModuleFinish($attempt);
    }

    public function submitAttempt(Request $request): RedirectResponse
    {
        $attempt = $this->getAttempt($request);

        if (! $attempt->status->isFinished()) {
            $this->scoringService->finalizeAttempt($attempt);
        }

        return redirect('/sesi/selesai');
    }

    private function redirectAfterModuleFinish(TestAttempt $attempt): RedirectResponse
    {
        $attempt->load('moduleStates');
        $hasRemaining = $attempt->moduleStates->contains(fn (AttemptModuleState $st): bool => ! $st->status->isFinished());

        if (! $hasRemaining) {
            $this->scoringService->finalizeAttempt($attempt);

            return redirect('/sesi/selesai');
        }

        return redirect('/sesi/kerjakan')->with('success', 'Subtes berhasil disimpan. Silakan lanjutkan ke subtes berikutnya.');
    }

    /**
     * @return array<int, mixed>
     */
    private function loadQuestionsForModule(string $code): array
    {
        return match ($code) {
            'tes1' => Soal::query()
                ->select(['id_soal', 'soal', 'a', 'b', 'c', 'd', 'gambar'])
                ->where('aktif', 'Y')
                ->orderBy('id_soal')
                ->get()
                ->toArray(),
            'tes2' => Soal2::query()
                ->select(['id_soal', 'soal', 'a', 'b', 'c', 'gambar'])
                ->where('aktif', 'Y')
                ->orderBy('id_soal')
                ->get()
                ->toArray(),
            'disc' => DiscPersonality::query()
                ->orderBy('no')
                ->get(['no', 'term', 'most', 'least'])
                ->groupBy('no')
                ->map(fn ($items, $no): array => [
                    'no' => (int) $no,
                    'items' => $items->values()->toArray(),
                ])
                ->values()
                ->all(),
            'papi' => PapiQuestion::query()
                ->orderBy('id')
                ->get(['id', 'question1', 'question2', 'value1', 'value2'])
                ->toArray(),
            default => [],
        };
    }

    private function getAttempt(Request $request): TestAttempt
    {
        /** @var TestAttempt $attempt */
        $attempt = $request->attributes->get('attempt');

        return $attempt;
    }

    private function ensureBelongsToAttempt(TestAttempt $attempt, AttemptModuleState $moduleState): void
    {
        if ($moduleState->test_attempt_id !== $attempt->id) {
            abort(403, 'Modul tidak sesuai dengan sesi pengerjaan Anda.');
        }
    }
}
