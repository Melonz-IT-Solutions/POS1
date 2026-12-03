<?php

namespace App\Mail;

use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SubscriptionCanceledMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant       $tenant,
        public readonly Subscription $subscription,
        public readonly bool         $immediately,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your POS1 subscription has been canceled',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.subscription-canceled',
        );
    }
}
