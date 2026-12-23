<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccessMethod;
use App\Enums\InvitationStatus;
use App\Enums\TestSessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTestSessionRequest;
use App\Http\Requests\UpdateTestSessionRequest;
use App\Models\SessionInvitation;
use App\Models\TestModule;
use App\Models\TestSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TestSessionController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $query = TestSession::query()
            ->where('access_method', AccessMethod::Code)
            ->withCount(['sessionModules', 'invitations', 'attempts'])
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('access_code', 'like', "%{$search}%");
            });
        }

        if ($status !== '' && TestSessionStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $sessions = $query->paginate(12)->withQueryString()->through(function (TestSession $session): array {
            return [
                'id' => $session->id,
                'title' => $session->title,
                'description' => $session->description,
                'access_method' => $session->access_method->value,
                'access_method_label' => $session->access_method->label(),
                'access_code' => $session->access_code,
                'quota' => $session->quota,
                'starts_at' => $session->starts_at?->toIso8601String(),
                'ends_at' => $session->ends_at?->toIso8601String(),
                'status' => $session->status->value,
                'status_label' => $session->status->label(),
                'session_modules_count' => $session->session_modules_count,
                'invitations_count' => $session->invitations_count,
                'attempts_count' => $session->attempts_count,
            ];
        });

        $baseCodeQuery = TestSession::query()->where('access_method', AccessMethod::Code);
        $stats = [
            'total' => (clone $baseCodeQuery)->count(),
            'active' => (clone $baseCodeQuery)->where('status', TestSessionStatus::Active)->count(),
            'scheduled' => (clone $baseCodeQuery)->where('status', TestSessionStatus::Scheduled)->count(),
            'draft' => (clone $baseCodeQuery)->where('status', TestSessionStatus::Draft)->count(),
            'closed' => (clone $baseCodeQuery)->where('status', TestSessionStatus::Closed)->count(),
        ];

        return Inertia::render('Admin/Sessions/Index', [
            'sessions' => $sessions,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function create(): InertiaResponse
    {
        return Inertia::render('Admin/Sessions/Form', [
            'session' => null,
            'availableModules' => $this->getAvailableModules(),
            'defaultRules' => $this->defaultRules(),
        ]);
    }

    public function store(StoreTestSessionRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $accessMethod = AccessMethod::from($validated['access_method']);

        $accessCode = null;
        $quota = null;

        if ($accessMethod === AccessMethod::Code) {
            $rawCode = trim((string) ($validated['access_code'] ?? ''));
            $accessCode = $rawCode !== '' ? strtoupper($rawCode) : TestSession::generateAccessCode();
            $quota = (int) $validated['quota'];
        }

        $session = DB::transaction(function () use ($validated, $accessMethod, $accessCode, $quota): TestSession {
            $session = TestSession::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'access_method' => $accessMethod,
                'access_code' => $accessCode,
                'quota' => $quota,
                'starts_at' => $validated['starts_at'],
                'ends_at' => $validated['ends_at'],
                'status' => TestSessionStatus::Draft,
                'rules' => $this->normalizeRules($validated['rules'] ?? []),
                'created_by' => Auth::id(),
            ]);

            foreach ($validated['modules'] as $index => $moduleData) {
                $session->sessionModules()->create([
                    'test_module_id' => (int) $moduleData['test_module_id'],
                    'sort_order' => $index + 1,
                    'duration_minutes' => (int) $moduleData['duration_minutes'],
                    'min_score' => $moduleData['min_score'] !== null && $moduleData['min_score'] !== ''
                        ? (float) $moduleData['min_score']
                        : null,
                ]);
            }

            if ($accessMethod === AccessMethod::Invitation) {
                $session->invitations()->create([
                    'name' => trim((string) $validated['invitee_name']),
                    'email' => strtolower(trim((string) $validated['invitee_email'])),
                    'phone' => trim((string) ($validated['invitee_phone'] ?? '')) ?: null,
                    'token' => SessionInvitation::generateToken(),
                    'status' => InvitationStatus::Pending,
                    'expires_at' => $validated['ends_at'],
                ]);
            }

            return $session;
        });

        return redirect("/admin/sessions/{$session->id}")
            ->with('success', 'Sesi psikotes berhasil dibuat.');
    }

    public function show(TestSession $testSession): InertiaResponse
    {
        $testSession->load(['sessionModules.module']);
        $testSession->loadCount(['invitations', 'attempts']);

        $inv = $testSession->access_method === AccessMethod::Invitation
            ? $testSession->invitations()->latest('id')->first()
            : null;

        $invitation = $inv !== null ? [
            'id' => $inv->id,
            'name' => $inv->name,
            'email' => $inv->email,
            'phone' => $inv->phone,
            'status' => $inv->status->value,
            'status_label' => $inv->status->label(),
            'invite_url' => url("/invite/{$inv->token}"),
            'sent_at' => $inv->sent_at?->toIso8601String(),
            'opened_at' => $inv->opened_at?->toIso8601String(),
        ] : null;

        return Inertia::render('Admin/Sessions/Show', [
            'invitation' => $invitation,
            'session' => [
                'id' => $testSession->id,
                'title' => $testSession->title,
                'description' => $testSession->description,
                'access_method' => $testSession->access_method->value,
                'access_method_label' => $testSession->access_method->label(),
                'access_code' => $testSession->access_code,
                'quota' => $testSession->quota,
                'remaining_quota' => $testSession->remainingQuota(),
                'starts_at' => $testSession->starts_at?->toIso8601String(),
                'ends_at' => $testSession->ends_at?->toIso8601String(),
                'status' => $testSession->status->value,
                'status_label' => $testSession->status->label(),
                'is_open_now' => $testSession->isOpenNow(),
                'rules' => array_merge($this->defaultRules(), $testSession->rules ?? []),
                'invitations_count' => $testSession->invitations_count,
                'attempts_count' => $testSession->attempts_count,
                'modules' => $testSession->sessionModules->map(fn ($sm): array => [
                    'id' => $sm->id,
                    'test_module_id' => $sm->test_module_id,
                    'code' => $sm->module?->code,
                    'name' => $sm->module?->name,
                    'sort_order' => $sm->sort_order,
                    'duration_minutes' => $sm->duration_minutes,
                    'min_score' => $sm->min_score !== null ? (float) $sm->min_score : null,
                ])->values()->all(),
            ],
        ]);
    }

    public function edit(TestSession $testSession): InertiaResponse
    {
        $testSession->load(['sessionModules.module']);
        $testSession->loadCount('attempts');
        $inv = $testSession->invitations()->latest('id')->first();

        return Inertia::render('Admin/Sessions/Form', [
            'session' => [
                'id' => $testSession->id,
                'title' => $testSession->title,
                'description' => $testSession->description,
                'access_method' => $testSession->access_method->value,
                'access_code' => $testSession->access_code,
                'quota' => $testSession->quota,
                'invitee_name' => $inv?->name ?? '',
                'invitee_email' => $inv?->email ?? '',
                'invitee_phone' => $inv?->phone ?? '',
                'starts_at' => $testSession->starts_at?->format('Y-m-d\TH:i'),
                'ends_at' => $testSession->ends_at?->format('Y-m-d\TH:i'),
                'status' => $testSession->status->value,
                'rules' => array_merge($this->defaultRules(), $testSession->rules ?? []),
                'attempts_count' => $testSession->attempts_count,
                'modules' => $testSession->sessionModules->map(fn ($sm): array => [
                    'test_module_id' => $sm->test_module_id,
                    'duration_minutes' => $sm->duration_minutes,
                    'min_score' => $sm->min_score !== null ? (string) $sm->min_score : '',
                ])->values()->all(),
            ],
            'availableModules' => $this->getAvailableModules(),
            'defaultRules' => $this->defaultRules(),
        ]);
    }

    public function update(UpdateTestSessionRequest $request, TestSession $testSession): RedirectResponse
    {
        $validated = $request->validated();
        $hasAttempts = $testSession->attempts()->exists();
        $accessMethod = AccessMethod::from($validated['access_method']);

        if ($hasAttempts && $accessMethod !== $testSession->access_method) {
            return back()->with('error', 'Metode akses tidak dapat diubah karena sudah ada peserta yang mengerjakan sesi ini.');
        }

        $accessCode = null;
        $quota = null;

        if ($accessMethod === AccessMethod::Code) {
            $rawCode = trim((string) ($validated['access_code'] ?? ''));
            $accessCode = $rawCode !== ''
                ? strtoupper($rawCode)
                : ($testSession->access_code ?: TestSession::generateAccessCode());
            $quota = (int) $validated['quota'];
        }

        DB::transaction(function () use ($testSession, $validated, $accessMethod, $accessCode, $quota, $hasAttempts): void {
            $testSession->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'access_method' => $accessMethod,
                'access_code' => $accessCode,
                'quota' => $quota,
                'starts_at' => $validated['starts_at'],
                'ends_at' => $validated['ends_at'],
                'rules' => $this->normalizeRules($validated['rules'] ?? []),
            ]);

            $incomingModuleIds = collect($validated['modules'])
                ->pluck('test_module_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if (! $hasAttempts) {
                $testSession->sessionModules()
                    ->whereNotIn('test_module_id', $incomingModuleIds)
                    ->delete();
            }

            foreach ($validated['modules'] as $index => $moduleData) {
                $testSession->sessionModules()->updateOrCreate(
                    ['test_module_id' => (int) $moduleData['test_module_id']],
                    [
                        'sort_order' => $index + 1,
                        'duration_minutes' => (int) $moduleData['duration_minutes'],
                        'min_score' => $moduleData['min_score'] !== null && $moduleData['min_score'] !== ''
                            ? (float) $moduleData['min_score']
                            : null,
                    ],
                );
            }

            if ($accessMethod === AccessMethod::Invitation && ! $hasAttempts) {
                $existingInv = $testSession->invitations()->latest('id')->first();
                $inviteeData = [
                    'name' => trim((string) $validated['invitee_name']),
                    'email' => strtolower(trim((string) $validated['invitee_email'])),
                    'phone' => trim((string) ($validated['invitee_phone'] ?? '')) ?: null,
                    'expires_at' => $validated['ends_at'],
                ];

                if ($existingInv !== null) {
                    $existingInv->update($inviteeData);
                } else {
                    $testSession->invitations()->create(array_merge($inviteeData, [
                        'token' => SessionInvitation::generateToken(),
                        'status' => InvitationStatus::Pending,
                    ]));
                }
            }
        });

        return redirect("/admin/sessions/{$testSession->id}")
            ->with('success', 'Sesi psikotes berhasil diperbarui.');
    }

    public function updateStatus(Request $request, TestSession $testSession): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(TestSessionStatus::class)],
        ]);

        $newStatus = TestSessionStatus::from($validated['status']);

        if (in_array($newStatus, [TestSessionStatus::Active, TestSessionStatus::Scheduled], true)
            && ! $testSession->sessionModules()->exists()) {
            return back()->with('error', 'Sesi tidak dapat diaktifkan sebelum memiliki minimal 1 modul tes.');
        }

        $testSession->update(['status' => $newStatus]);

        return back()->with('success', "Status sesi diubah menjadi {$newStatus->label()}.");
    }

    public function regenerateCode(TestSession $testSession): RedirectResponse
    {
        if ($testSession->access_method !== AccessMethod::Code) {
            return back()->with('error', 'Regenerasi kode hanya berlaku untuk sesi metode By Code.');
        }

        $testSession->update([
            'access_code' => TestSession::generateAccessCode(),
        ]);

        return back()->with('success', 'Kode akses sesi berhasil diperbarui.');
    }

    public function destroy(TestSession $testSession): RedirectResponse
    {
        if ($testSession->attempts()->exists()) {
            return back()->with('error', 'Sesi yang sudah memiliki pengerjaan peserta tidak dapat dihapus.');
        }

        $testSession->delete();

        return redirect('/admin/sessions')->with('success', 'Sesi psikotes berhasil dihapus.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getAvailableModules(): array
    {
        return TestModule::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (TestModule $module): array => [
                'id' => $module->id,
                'code' => $module->code,
                'name' => $module->name,
                'description' => $module->description,
                'default_duration_minutes' => $module->default_duration_minutes,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultRules(): array
    {
        return [
            'require_camera' => true,
            'anti_tab_switch' => true,
            'show_result_to_participant' => false,
            'instructions' => "1. Pastikan koneksi internet stabil dan perangkat memiliki daya cukup.\n2. Kerjakan setiap subtes secara mandiri dalam batas waktu yang tersedia.\n3. Jangan menutup atau berpindah tab selama pengerjaan berlangsung.",
            'consent_text' => 'Saya menyatakan akan mengerjakan seluruh rangkaian psikotes ini secara jujur, mandiri, dan mematuhi seluruh tata tertib yang berlaku.',
        ];
    }

    /**
     * @param array<string, mixed> $rules
     * @return array<string, mixed>
     */
    private function normalizeRules(array $rules): array
    {
        $defaults = $this->defaultRules();

        return [
            'require_camera' => (bool) ($rules['require_camera'] ?? $defaults['require_camera']),
            'anti_tab_switch' => (bool) ($rules['anti_tab_switch'] ?? $defaults['anti_tab_switch']),
            'show_result_to_participant' => (bool) ($rules['show_result_to_participant'] ?? $defaults['show_result_to_participant']),
            'instructions' => trim((string) ($rules['instructions'] ?? $defaults['instructions'])),
            'consent_text' => trim((string) ($rules['consent_text'] ?? $defaults['consent_text'])),
        ];
    }
}
