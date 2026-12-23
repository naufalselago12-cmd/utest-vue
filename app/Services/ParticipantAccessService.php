<?php

namespace App\Services;

use App\Enums\AccessMethod;
use App\Enums\AttemptStatus;
use App\Enums\InvitationStatus;
use App\Enums\ModuleStatus;
use App\Enums\TestSessionStatus;
use App\Models\Participant;
use App\Models\SessionInvitation;
use App\Models\TestAttempt;
use App\Models\TestSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParticipantAccessService
{
    public function verifyByInvitation(
        SessionInvitation $invitation,
        string $email,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): TestAttempt {
        $normalizedEmail = strtolower(trim($email));

        if (! $invitation->isUsable()) {
            throw ValidationException::withMessages([
                'email' => 'Link undangan ini sudah dicabut atau kedaluwarsa.',
            ]);
        }

        if (strtolower($invitation->email) !== $normalizedEmail) {
            throw ValidationException::withMessages([
                'email' => 'Email tidak cocok dengan data undangan. Gunakan email yang menerima undangan.',
            ]);
        }

        $session = $invitation->session;
        if ($session === null) {
            throw ValidationException::withMessages([
                'email' => 'Sesi psikotes tidak ditemukan.',
            ]);
        }

        $existingAttempt = TestAttempt::query()
            ->where('test_session_id', $session->id)
            ->where('session_invitation_id', $invitation->id)
            ->first();

        if ($existingAttempt !== null) {
            if (! $existingAttempt->status->isFinished()) {
                $this->assertSessionOpen($session, 'email');
            }

            return $existingAttempt;
        }

        $this->assertSessionOpen($session, 'email');

        return DB::transaction(function () use ($session, $invitation, $normalizedEmail, $ipAddress, $userAgent): TestAttempt {
            $participant = Participant::firstOrCreate(
                ['email' => $normalizedEmail],
                [
                    'nama' => $invitation->name,
                    'phone' => $invitation->phone,
                ],
            );

            if (trim($participant->nama) === '') {
                $participant->update([
                    'nama' => $invitation->name,
                    'phone' => $participant->phone ?: $invitation->phone,
                ]);
            }

            $existingByParticipant = TestAttempt::query()
                ->where('test_session_id', $session->id)
                ->where('participant_id', $participant->id)
                ->first();

            if ($existingByParticipant !== null) {
                return $existingByParticipant;
            }

            $attempt = TestAttempt::create([
                'test_session_id' => $session->id,
                'participant_id' => $participant->id,
                'session_invitation_id' => $invitation->id,
                'attempt_token' => TestAttempt::generateAttemptToken(),
                'status' => AttemptStatus::Verified,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);

            $invitation->update([
                'status' => InvitationStatus::Used,
                'opened_at' => $invitation->opened_at ?? now(),
            ]);

            return $attempt;
        });
    }

    public function verifyByCode(
        string $accessCode,
        string $email,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): TestAttempt {
        $normalizedCode = strtoupper(trim($accessCode));
        $normalizedEmail = strtolower(trim($email));

        $session = TestSession::query()
            ->where('access_method', AccessMethod::Code)
            ->where('access_code', $normalizedCode)
            ->first();

        if ($session === null) {
            throw ValidationException::withMessages([
                'access_code' => 'Kode sesi tidak ditemukan. Periksa kembali kode yang diberikan HR.',
            ]);
        }

        return DB::transaction(function () use ($session, $normalizedEmail, $ipAddress, $userAgent): TestAttempt {
            /** @var TestSession $lockedSession */
            $lockedSession = TestSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $participant = Participant::firstOrCreate(
                ['email' => $normalizedEmail],
                ['nama' => ''],
            );

            $existingAttempt = TestAttempt::query()
                ->where('test_session_id', $lockedSession->id)
                ->where('participant_id', $participant->id)
                ->first();

            if ($existingAttempt !== null) {
                if (! $existingAttempt->status->isFinished()) {
                    $this->assertSessionOpen($lockedSession, 'access_code');
                }

                return $existingAttempt;
            }

            $this->assertSessionOpen($lockedSession, 'access_code');

            if ($lockedSession->quota !== null && $lockedSession->attempts()->count() >= $lockedSession->quota) {
                throw ValidationException::withMessages([
                    'access_code' => 'Kuota peserta untuk sesi psikotes ini sudah penuh.',
                ]);
            }

            return TestAttempt::create([
                'test_session_id' => $lockedSession->id,
                'participant_id' => $participant->id,
                'attempt_token' => TestAttempt::generateAttemptToken(),
                'status' => AttemptStatus::Verified,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);
        });
    }

    public function initializeModuleStates(TestAttempt $attempt): void
    {
        $sessionModules = $attempt->session->sessionModules()->orderBy('sort_order')->get();

        foreach ($sessionModules as $sessionModule) {
            $attempt->moduleStates()->firstOrCreate(
                ['test_session_module_id' => $sessionModule->id],
                ['status' => ModuleStatus::Pending],
            );
        }
    }

    public function nextUrlForAttempt(TestAttempt $attempt): string
    {
        return match ($attempt->status) {
            AttemptStatus::Verified => '/sesi/profil',
            AttemptStatus::ProfileCompleted => '/sesi/persetujuan',
            AttemptStatus::Consented, AttemptStatus::InProgress => '/sesi/kerjakan',
            AttemptStatus::Submitted, AttemptStatus::Scored, AttemptStatus::Expired => '/sesi/selesai',
        };
    }

    private function assertSessionOpen(TestSession $session, string $errorField): void
    {
        if ($session->status === TestSessionStatus::Draft) {
            throw ValidationException::withMessages([
                $errorField => 'Sesi psikotes belum dipublikasikan oleh HR.',
            ]);
        }

        if ($session->status === TestSessionStatus::Closed) {
            throw ValidationException::withMessages([
                $errorField => 'Sesi psikotes ini sudah ditutup.',
            ]);
        }

        $now = now();

        if ($session->status === TestSessionStatus::Scheduled && $session->starts_at !== null && $now->lt($session->starts_at)) {
            $startLabel = $session->starts_at->format('d M Y, H:i');

            throw ValidationException::withMessages([
                $errorField => "Sesi psikotes belum dimulai. Jadwal mulai: {$startLabel}.",
            ]);
        }

        if ($session->ends_at !== null && $now->gt($session->ends_at)) {
            throw ValidationException::withMessages([
                $errorField => 'Waktu pelaksanaan sesi psikotes ini sudah berakhir.',
            ]);
        }
    }
}
