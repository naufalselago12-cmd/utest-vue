<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccessMethod;
use App\Enums\AttemptStatus;
use App\Enums\InvitationStatus;
use App\Enums\TestSessionStatus;
use App\Http\Controllers\Controller;
use App\Mail\SessionInvitationMail;
use App\Models\Participant;
use App\Models\SessionInvitation;
use App\Models\TestModule;
use App\Models\TestSession;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CandidateInvitationController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $search = trim((string) $request->query('search', ''));
        $stage = (string) $request->query('stage', '');

        $query = SessionInvitation::query()
            ->with([
                'session.sessionModules.module',
                'attempt.participant',
                'attempt.moduleStates.sessionModule.module',
            ])
            ->whereHas('session', fn ($q) => $q->where('access_method', AccessMethod::Invitation))
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($stage !== '') {
            if ($stage === 'in_progress') {
                $query->whereHas('attempt', fn ($q) => $q->whereIn('status', [
                    AttemptStatus::Verified,
                    AttemptStatus::ProfileCompleted,
                    AttemptStatus::Consented,
                    AttemptStatus::InProgress,
                ]));
            } elseif ($stage === 'scored') {
                $query->whereHas('attempt', fn ($q) => $q->whereIn('status', [
                    AttemptStatus::Submitted,
                    AttemptStatus::Scored,
                ]));
            } elseif (InvitationStatus::tryFrom($stage) !== null) {
                $query->where('status', $stage);
            }
        }

        $invitations = $query->paginate(15)->withQueryString()->through(function (SessionInvitation $inv): array {
            $attempt = $inv->attempt;
            $session = $inv->session;

            $stageKey = $inv->status->value;
            $stageLabel = $inv->status->label();

            if ($attempt !== null) {
                $stageKey = $attempt->status->value;
                $stageLabel = $attempt->status->label();
            } elseif ($inv->status !== InvitationStatus::Revoked && $inv->expires_at !== null && now()->gt($inv->expires_at)) {
                $stageKey = 'expired';
                $stageLabel = 'Kedaluwarsa';
            }

            return [
                'id' => $inv->id,
                'name' => $inv->name,
                'email' => $inv->email,
                'phone' => $inv->phone,
                'position' => $attempt?->participant?->posisi_dilamar
                    ?? ($session?->rules['candidate_position'] ?? null),
                'invite_url' => url("/invite/{$inv->token}"),
                'invitation_status' => $inv->status->value,
                'stage_key' => $stageKey,
                'stage_label' => $stageLabel,
                'sent_at' => $inv->sent_at?->toIso8601String(),
                'expires_at' => $inv->expires_at?->toIso8601String(),
                'modules' => $session?->sessionModules->map(fn ($sm): string => strtoupper((string) $sm->module?->code))->values()->all() ?? [],
                'attempt_id' => $attempt?->id,
                'submitted_at' => $attempt?->submitted_at?->toIso8601String(),
            ];
        });

        $baseQuery = SessionInvitation::query()
            ->whereHas('session', fn ($q) => $q->where('access_method', AccessMethod::Invitation));

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'waiting' => (clone $baseQuery)->whereIn('status', [InvitationStatus::Pending, InvitationStatus::Sent, InvitationStatus::Opened])->count(),
            'in_progress' => (clone $baseQuery)->whereHas('attempt', fn ($q) => $q->whereIn('status', [
                AttemptStatus::Verified,
                AttemptStatus::ProfileCompleted,
                AttemptStatus::Consented,
                AttemptStatus::InProgress,
            ]))->count(),
            'scored' => (clone $baseQuery)->whereHas('attempt', fn ($q) => $q->whereIn('status', [
                AttemptStatus::Submitted,
                AttemptStatus::Scored,
            ]))->count(),
        ];

        return Inertia::render('Admin/Invitations/Index', [
            'invitations' => $invitations,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'stage' => $stage,
            ],
            'createdInviteUrl' => $request->session()->get('created_invite_url'),
        ]);
    }

    public function create(): InertiaResponse
    {
        $availableModules = TestModule::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (TestModule $m): array => [
                'id' => $m->id,
                'code' => $m->code,
                'name' => $m->name,
                'description' => $m->description,
                'default_duration_minutes' => $m->default_duration_minutes,
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Invitations/Create', [
            'availableModules' => $availableModules,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:120'],
            'expiry_preset' => ['required', 'in:24h,3d,7d,custom'],
            'custom_expires_at' => ['required_if:expiry_preset,custom', 'nullable', 'date', 'after:now'],
            'require_camera' => ['boolean'],
            'anti_tab_switch' => ['boolean'],
            'show_result_to_participant' => ['boolean'],
            'send_email' => ['boolean'],
            'modules' => ['required', 'array', 'min:1'],
            'modules.*.test_module_id' => ['required', 'integer', 'distinct', 'exists:test_modules,id'],
            'modules.*.duration_minutes' => ['required', 'integer', 'min:1', 'max:300'],
            'modules.*.min_score' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ], [
            'name.required' => 'Nama kandidat wajib diisi.',
            'email.required' => 'Email kandidat wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'custom_expires_at.required_if' => 'Pilih tanggal batas waktu link.',
            'custom_expires_at.after' => 'Batas waktu harus lebih lambat dari sekarang.',
            'modules.required' => 'Pilih minimal 1 modul psikotes.',
            'modules.min' => 'Pilih minimal 1 modul psikotes.',
        ]);

        $startsAt = now();
        $endsAt = match ($validated['expiry_preset']) {
            '24h' => $startsAt->copy()->addHours(24),
            '3d' => $startsAt->copy()->addDays(3),
            '7d' => $startsAt->copy()->addDays(7),
            'custom' => Carbon::parse($validated['custom_expires_at']),
        };

        $name = trim($validated['name']);
        $email = strtolower(trim($validated['email']));
        $phone = trim((string) ($validated['phone'] ?? '')) ?: null;
        $position = trim((string) ($validated['position'] ?? '')) ?: null;

        $invitation = DB::transaction(function () use ($validated, $name, $email, $phone, $position, $startsAt, $endsAt): SessionInvitation {
            $title = $position !== null ? "Psikotes — {$name} ({$position})" : "Psikotes — {$name}";

            $session = TestSession::create([
                'title' => mb_substr($title, 0, 180),
                'description' => 'Undangan psikotes personal.',
                'access_method' => AccessMethod::Invitation,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => TestSessionStatus::Active,
                'rules' => [
                    'require_camera' => (bool) ($validated['require_camera'] ?? true),
                    'anti_tab_switch' => (bool) ($validated['anti_tab_switch'] ?? true),
                    'show_result_to_participant' => (bool) ($validated['show_result_to_participant'] ?? false),
                    'candidate_position' => $position,
                    'instructions' => "1. Pastikan koneksi internet stabil dan perangkat memiliki daya cukup.\n2. Kerjakan setiap subtes secara mandiri dalam batas waktu yang tersedia.\n3. Jangan menutup atau berpindah tab selama pengerjaan berlangsung.",
                    'consent_text' => 'Saya menyatakan akan mengerjakan seluruh rangkaian psikotes ini secara jujur, mandiri, dan mematuhi seluruh tata tertib yang berlaku.',
                ],
                'created_by' => Auth::id(),
            ]);

            foreach ($validated['modules'] as $index => $mod) {
                $session->sessionModules()->create([
                    'test_module_id' => (int) $mod['test_module_id'],
                    'sort_order' => $index + 1,
                    'duration_minutes' => (int) $mod['duration_minutes'],
                    'min_score' => ($mod['min_score'] ?? '') !== '' && $mod['min_score'] !== null
                        ? (float) $mod['min_score']
                        : null,
                ]);
            }

            if ($position !== null) {
                $participant = Participant::firstOrCreate(
                    ['email' => $email],
                    ['nama' => $name, 'phone' => $phone, 'posisi_dilamar' => $position],
                );
                if (empty($participant->posisi_dilamar)) {
                    $participant->update(['posisi_dilamar' => $position]);
                }
            }

            return $session->invitations()->create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'token' => SessionInvitation::generateToken(),
                'status' => InvitationStatus::Pending,
                'expires_at' => $endsAt,
            ]);
        });

        $sendEmail = (bool) ($validated['send_email'] ?? false);
        if ($sendEmail) {
            $invitation->load('session.sessionModules.module');
            Mail::to($invitation->email)->send(new SessionInvitationMail($invitation));
            $invitation->update([
                'status' => InvitationStatus::Sent,
                'sent_at' => now(),
            ]);
        }

        $inviteUrl = url("/invite/{$invitation->token}");
        $message = $sendEmail
            ? "Undangan psikotes untuk {$name} telah dibuat dan dikirim ke {$email}."
            : "Link psikotes untuk {$name} siap dibagikan.";

        return redirect('/admin/invitations')
            ->with('success', $message)
            ->with('created_invite_url', $inviteUrl);
    }

    public function send(SessionInvitation $invitation): RedirectResponse
    {
        if ($invitation->status === InvitationStatus::Revoked) {
            return back()->with('error', 'Undangan yang sudah dicabut tidak dapat dikirim.');
        }

        $invitation->load('session.sessionModules.module');
        Mail::to($invitation->email)->send(new SessionInvitationMail($invitation));

        $updates = ['sent_at' => now()];
        if ($invitation->status === InvitationStatus::Pending) {
            $updates['status'] = InvitationStatus::Sent;
        }
        $invitation->update($updates);

        return back()->with('success', "Email undangan berhasil dikirim ke {$invitation->email}.");
    }

    public function revoke(SessionInvitation $invitation): RedirectResponse
    {
        if ($invitation->status === InvitationStatus::Used || $invitation->attempt()->exists()) {
            return back()->with('error', 'Undangan yang sudah digunakan kandidat tidak dapat dicabut.');
        }

        $invitation->update(['status' => InvitationStatus::Revoked]);
        $invitation->session?->update(['status' => TestSessionStatus::Closed]);

        return back()->with('success', "Undangan untuk {$invitation->name} berhasil dicabut.");
    }

    public function destroy(SessionInvitation $invitation): RedirectResponse
    {
        if ($invitation->status === InvitationStatus::Used || $invitation->attempt()->exists()) {
            return back()->with('error', 'Undangan yang sudah dikerjakan kandidat tidak dapat dihapus.');
        }

        $session = $invitation->session;
        $invitation->delete();

        if ($session !== null && $session->access_method === AccessMethod::Invitation && ! $session->attempts()->exists()) {
            $session->delete();
        }

        return back()->with('success', 'Undangan kandidat berhasil dihapus.');
    }
}
