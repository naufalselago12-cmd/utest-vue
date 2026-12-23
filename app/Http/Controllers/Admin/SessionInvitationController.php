<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccessMethod;
use App\Enums\InvitationStatus;
use App\Http\Controllers\Controller;
use App\Mail\SessionInvitationMail;
use App\Models\SessionInvitation;
use App\Models\TestSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SessionInvitationController extends Controller
{
    public function store(Request $request, TestSession $testSession): RedirectResponse
    {
        if ($testSession->access_method !== AccessMethod::Invitation) {
            return back()->with('error', 'Undangan hanya tersedia untuk sesi dengan metode By Invitation.');
        }

        if ($testSession->invitations()->exists()) {
            return back()->with('error', 'Sesi By Invitation hanya diperuntukkan bagi 1 peserta. Edit atau hapus undangan yang ada jika ingin mengganti peserta.');
        }

        $normalizedEmail = strtolower(trim((string) $request->input('email', '')));
        $request->merge(['email' => $normalizedEmail]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
        ], [
            'name.required' => 'Nama peserta wajib diisi.',
            'email.required' => 'Email peserta wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $testSession->invitations()->create([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'token' => SessionInvitation::generateToken(),
            'status' => InvitationStatus::Pending,
            'expires_at' => $testSession->ends_at,
        ]);

        return back()->with('success', 'Data peserta undangan dan link unik berhasil dibuat.');
    }

    public function send(TestSession $testSession, SessionInvitation $invitation): RedirectResponse
    {
        $this->ensureBelongsToSession($testSession, $invitation);

        if ($invitation->status === InvitationStatus::Revoked) {
            return back()->with('error', 'Undangan yang sudah dicabut tidak dapat dikirim.');
        }

        $invitation->setRelation('session', $testSession);
        Mail::to($invitation->email)->send(new SessionInvitationMail($invitation));

        $updates = ['sent_at' => now()];
        if ($invitation->status === InvitationStatus::Pending) {
            $updates['status'] = InvitationStatus::Sent;
        }
        $invitation->update($updates);

        return back()->with('success', "Undangan berhasil dikirim ke {$invitation->email}.");
    }

    public function regenerateLink(TestSession $testSession, SessionInvitation $invitation): RedirectResponse
    {
        $this->ensureBelongsToSession($testSession, $invitation);

        if ($invitation->status === InvitationStatus::Used || $invitation->attempt()->exists()) {
            return back()->with('error', 'Link tidak dapat digenerate ulang karena peserta sudah mulai mengerjakan.');
        }

        $invitation->update([
            'token' => SessionInvitation::generateToken(),
            'status' => InvitationStatus::Pending,
            'sent_at' => null,
            'opened_at' => null,
        ]);

        return back()->with('success', 'Link unik undangan berhasil diperbarui.');
    }

    public function revoke(TestSession $testSession, SessionInvitation $invitation): RedirectResponse
    {
        $this->ensureBelongsToSession($testSession, $invitation);

        if ($invitation->status === InvitationStatus::Used || $invitation->attempt()->exists()) {
            return back()->with('error', 'Undangan yang sudah digunakan peserta tidak dapat dicabut.');
        }

        $invitation->update(['status' => InvitationStatus::Revoked]);

        return back()->with('success', "Undangan untuk {$invitation->email} berhasil dicabut.");
    }

    public function destroy(TestSession $testSession, SessionInvitation $invitation): RedirectResponse
    {
        $this->ensureBelongsToSession($testSession, $invitation);

        if ($invitation->status === InvitationStatus::Used || $invitation->attempt()->exists()) {
            return back()->with('error', 'Undangan yang sudah digunakan peserta tidak dapat dihapus.');
        }

        $invitation->delete();

        return back()->with('success', 'Undangan peserta berhasil dihapus.');
    }

    private function ensureBelongsToSession(TestSession $testSession, SessionInvitation $invitation): void
    {
        if ($invitation->test_session_id !== $testSession->id) {
            abort(404);
        }
    }
}
