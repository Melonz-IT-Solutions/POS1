<?php

namespace App\Mail;

use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SubscriptionActivatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant       $tenant,
        public readonly Subscription $subscription,
    ) {}

    public function envelope(): Envelope
    {
        $planName = $this->subscription->plan?->name ?? 'Pro';

        return new Envelope(
            subject: "Your {$planName} subscription is now active",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.subscription-activated',
        );
    }
}
