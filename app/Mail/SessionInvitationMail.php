<?php

namespace App\Mail;

use App\Models\SessionInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SessionInvitationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly SessionInvitation $invitation,
    ) {}

    public function envelope(): Envelope
    {
        $sessionTitle = $this->invitation->session?->title ?? 'Sesi Psikotes';

        return new Envelope(
            subject: "Undangan Psikotes Online: {$sessionTitle}",
        );
    }

    public function content(): Content
    {
        $session = $this->invitation->session;
        $session?->loadMissing('sessionModules.module');

        return new Content(
            view: 'emails.session-invitation',
            with: [
                'invitation' => $this->invitation,
                'session' => $session,
                'inviteUrl' => url("/invite/{$this->invitation->token}"),
            ],
        );
    }
}
