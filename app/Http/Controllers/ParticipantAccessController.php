<?php

namespace App\Http\Controllers;

use App\Enums\AttemptStatus;
use App\Enums\InvitationStatus;
use App\Http\Middleware\EnsureValidAttempt;
use App\Models\SessionInvitation;
use App\Models\TestAttempt;
use App\Services\ParticipantAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ParticipantAccessController extends Controller
{
    public function __construct(
        private readonly ParticipantAccessService $accessService,
    ) {}

    public function showCodeForm(): InertiaResponse
    {
        return Inertia::render('Participant/AccessCode');
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'access_code' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email', 'max:160'],
        ], [
            'access_code.required' => 'Kode sesi wajib diisi.',
            'email.required' => 'Email peserta wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $attempt = $this->accessService->verifyByCode(
            accessCode: $validated['access_code'],
            email: $validated['email'],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return $this->attachAttemptAndRedirect($request, $attempt);
    }

    public function showInviteForm(string $token): InertiaResponse
    {
        $invitation = SessionInvitation::query()
            ->with(['session.sessionModules.module'])
            ->where('token', $token)
            ->first();

        if ($invitation === null || $invitation->session === null) {
            return Inertia::render('Participant/InviteVerify', [
                'token' => $token,
                'invitation' => null,
                'errorReason' => 'Link undangan tidak ditemukan atau sudah tidak berlaku.',
            ]);
        }

        if (in_array($invitation->status, [InvitationStatus::Pending, InvitationStatus::Sent], true)) {
            $invitation->update([
                'status' => InvitationStatus::Opened,
                'opened_at' => $invitation->opened_at ?? now(),
            ]);
        }

        $errorReason = null;
        if (! $invitation->isUsable()) {
            $errorReason = 'Link undangan ini sudah dicabut atau kedaluwarsa.';
        }

        return Inertia::render('Participant/InviteVerify', [
            'token' => $token,
            'errorReason' => $errorReason,
            'invitation' => [
                'name' => $invitation->name,
                'masked_email' => $this->maskEmail($invitation->email),
                'session_title' => $invitation->session->title,
                'session_description' => $invitation->session->description,
                'starts_at' => $invitation->session->starts_at?->toIso8601String(),
                'ends_at' => $invitation->session->ends_at?->toIso8601String(),
                'modules_count' => $invitation->session->sessionModules->count(),
                'total_duration' => $invitation->session->sessionModules->sum('duration_minutes'),
            ],
        ]);
    }

    public function verifyInvite(Request $request, string $token): RedirectResponse
    {
        $invitation = SessionInvitation::query()
            ->with('session')
            ->where('token', $token)
            ->first();

        if ($invitation === null) {
            return back()->withErrors([
                'email' => 'Link undangan tidak ditemukan.',
            ]);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:160'],
        ], [
            'email.required' => 'Masukkan email Anda untuk verifikasi identitas.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $attempt = $this->accessService->verifyByInvitation(
            invitation: $invitation,
            email: $validated['email'],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return $this->attachAttemptAndRedirect($request, $attempt);
    }

    public function showProfile(Request $request): InertiaResponse|RedirectResponse
    {
        $attempt = $this->getAttempt($request);

        if (! in_array($attempt->status, [AttemptStatus::Verified, AttemptStatus::ProfileCompleted], true)) {
            return redirect($this->accessService->nextUrlForAttempt($attempt));
        }

        $participant = $attempt->participant;

        return Inertia::render('Participant/Profile', [
            'sessionTitle' => $attempt->session->title,
            'participant' => [
                'email' => $participant->email,
                'nama' => $participant->nama,
                'phone' => $participant->phone ?? '',
                'tgl_lahir' => $participant->tgl_lahir?->format('Y-m-d') ?? '',
                'jk' => $participant->jk ?? '',
                'alamat' => $participant->alamat ?? '',
                'pendidikan' => $participant->pendidikan ?? '',
                'posisi_dilamar' => $participant->posisi_dilamar ?? '',
            ],
        ]);
    }

    public function saveProfile(Request $request): RedirectResponse
    {
        $attempt = $this->getAttempt($request);

        if (! in_array($attempt->status, [AttemptStatus::Verified, AttemptStatus::ProfileCompleted], true)) {
            return redirect($this->accessService->nextUrlForAttempt($attempt));
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:30'],
            'tgl_lahir' => ['required', 'date', 'before:today'],
            'jk' => ['required', 'in:Laki-laki,Perempuan'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'pendidikan' => ['nullable', 'string', 'max:100'],
            'posisi_dilamar' => ['nullable', 'string', 'max:120'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor telepon / WhatsApp wajib diisi.',
            'tgl_lahir.required' => 'Tanggal lahir wajib diisi.',
            'jk.required' => 'Jenis kelamin wajib dipilih.',
        ]);

        $attempt->participant->update($validated);

        if ($attempt->status === AttemptStatus::Verified) {
            $attempt->update(['status' => AttemptStatus::ProfileCompleted]);
        }

        return redirect('/sesi/persetujuan');
    }

    public function showConsent(Request $request): InertiaResponse|RedirectResponse
    {
        $attempt = $this->getAttempt($request);

        if ($attempt->status === AttemptStatus::Verified) {
            return redirect('/sesi/profil');
        }

        if ($attempt->status !== AttemptStatus::ProfileCompleted) {
            return redirect($this->accessService->nextUrlForAttempt($attempt));
        }

        $session = $attempt->session;
        $rules = $session->rules ?? [];

        return Inertia::render('Participant/Consent', [
            'session' => [
                'title' => $session->title,
                'description' => $session->description,
                'require_camera' => (bool) ($rules['require_camera'] ?? false),
                'anti_tab_switch' => (bool) ($rules['anti_tab_switch'] ?? false),
                'instructions' => (string) ($rules['instructions'] ?? ''),
                'consent_text' => (string) ($rules['consent_text'] ?? 'Saya menyetujui seluruh ketentuan dan aturan pengerjaan psikotes.'),
                'modules' => $session->sessionModules->map(fn ($sm): array => [
                    'id' => $sm->id,
                    'sort_order' => $sm->sort_order,
                    'name' => $sm->module?->name,
                    'duration_minutes' => $sm->duration_minutes,
                ])->values()->all(),
            ],
            'participantName' => $attempt->participant->nama,
            'hasVerificationPhoto' => ! empty(($attempt->webcam_photos ?? [])['verification']),
        ]);
    }

    public function uploadVerificationPhoto(Request $request): JsonResponse
    {
        $attempt = $this->getAttempt($request);

        $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $file = $request->file('photo');
        $ext = $file->extension() ?: 'jpg';
        $dir = public_path('assets/fotowebcam');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $fileName = 'attempt-'.$attempt->id.'-verify-'.time().'.'.$ext;
        $file->move($dir, $fileName);

        $photos = $attempt->webcam_photos ?? [];
        $photos['verification'] = $fileName;
        $attempt->update(['webcam_photos' => $photos]);

        return response()->json([
            'status' => 'ok',
            'filename' => $fileName,
        ]);
    }

    public function acceptConsent(Request $request): RedirectResponse
    {
        $attempt = $this->getAttempt($request);

        if ($attempt->status === AttemptStatus::Verified) {
            return redirect('/sesi/profil');
        }

        if ($attempt->status !== AttemptStatus::ProfileCompleted) {
            return redirect($this->accessService->nextUrlForAttempt($attempt));
        }

        $request->validate([
            'agreed' => ['accepted'],
        ], [
            'agreed.accepted' => 'Anda harus menyetujui ketentuan pengerjaan terlebih dahulu.',
        ]);

        $requireCamera = (bool) (($attempt->session->rules ?? [])['require_camera'] ?? false);
        $hasPhoto = ! empty(($attempt->webcam_photos ?? [])['verification']);

        if ($requireCamera && ! $hasPhoto) {
            return back()->withErrors([
                'photo' => 'Verifikasi foto kamera wajib diambil sebelum memulai psikotes.',
            ]);
        }

        $attempt->update([
            'status' => AttemptStatus::Consented,
            'consented_at' => now(),
        ]);

        $this->accessService->initializeModuleStates($attempt);

        return redirect('/sesi/kerjakan');
    }

    public function showRunnerLobby(Request $request): InertiaResponse|RedirectResponse
    {
        $attempt = $this->getAttempt($request);

        if (! in_array($attempt->status, [AttemptStatus::Consented, AttemptStatus::InProgress], true)) {
            return redirect($this->accessService->nextUrlForAttempt($attempt));
        }

        $attempt->load(['moduleStates.sessionModule.module']);

        return Inertia::render('Participant/TestLobby', [
            'sessionTitle' => $attempt->session->title,
            'participantName' => $attempt->participant->nama,
            'attemptStatus' => $attempt->status->value,
            'modules' => $attempt->moduleStates
                ->sortBy(fn ($st): int => $st->sessionModule?->sort_order ?? 0)
                ->map(fn ($st): array => [
                    'id' => $st->id,
                    'sort_order' => $st->sessionModule?->sort_order ?? 0,
                    'code' => $st->sessionModule?->module?->code,
                    'name' => $st->sessionModule?->module?->name,
                    'duration_minutes' => $st->sessionModule?->duration_minutes ?? 0,
                    'status' => $st->status->value,
                    'status_label' => $st->status->label(),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function showCompleted(Request $request): InertiaResponse|RedirectResponse
    {
        $attempt = $this->getAttempt($request);

        if (! $attempt->status->isFinished()) {
            return redirect($this->accessService->nextUrlForAttempt($attempt));
        }

        $showResult = (bool) (($attempt->session->rules ?? [])['show_result_to_participant'] ?? false);
        $moduleSummaries = [];

        if ($showResult) {
            $attempt->loadMissing('moduleStates.sessionModule.module');
            $moduleSummaries = $attempt->moduleStates
                ->sortBy(fn ($st): int => $st->sessionModule?->sort_order ?? 0)
                ->map(fn ($st): array => [
                    'name' => $st->sessionModule?->module?->name,
                    'code' => $st->sessionModule?->module?->code,
                    'score' => $st->score !== null ? (float) $st->score : null,
                    'passed' => $st->passed,
                    'summary' => $st->result_summary ?? [],
                ])
                ->values()
                ->all();
        }

        return Inertia::render('Participant/Completed', [
            'sessionTitle' => $attempt->session->title,
            'participantName' => $attempt->participant->nama,
            'submittedAt' => $attempt->submitted_at?->toIso8601String(),
            'showResult' => $showResult,
            'moduleSummaries' => $moduleSummaries,
        ]);
    }

    private function attachAttemptAndRedirect(Request $request, TestAttempt $attempt): RedirectResponse
    {
        $request->session()->put(EnsureValidAttempt::SESSION_KEY, $attempt->attempt_token);

        return redirect($this->accessService->nextUrlForAttempt($attempt))
            ->withCookie(cookie(EnsureValidAttempt::SESSION_KEY, $attempt->attempt_token, 60 * 12));
    }

    private function getAttempt(Request $request): TestAttempt
    {
        /** @var TestAttempt $attempt */
        $attempt = $request->attributes->get('attempt');

        return $attempt;
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return $email;
        }

        [$local, $domain] = $parts;
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.'***@'.$domain;
    }
}
