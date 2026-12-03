<?php

namespace App\Mail;

use App\Models\TeamInvitation;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InviteUserMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly TeamInvitation $invitation,
        public readonly Tenant         $tenant,
        public readonly ?User          $invitedBy,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You've been invited to join {$this->tenant->name} on POS1",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.invite-user',
            with: [
                'acceptUrl' => url('/invitations/' . $this->invitation->token),
                'expiresAt' => $this->invitation->expires_at->format('F j, Y'),
            ],
        );
    }
}
