<?php

namespace App\Mail;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TrialEndingSoonMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant $tenant,
        public readonly int    $daysLeft,
    ) {}

    public function envelope(): Envelope
    {
        $label = $this->daysLeft === 1 ? 'tomorrow' : "in {$this->daysLeft} days";

        return new Envelope(
            subject: "Your POS1 free trial ends {$label}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.trial-ending-soon',
        );
    }
}
