<?php

namespace App\Mail;

use App\Models\Shift;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ShiftClosedReportMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant $tenant,
        public readonly Shift  $shift,
        public readonly array  $stats,
    ) {}

    public function envelope(): Envelope
    {
        $cashier = $this->shift->cashier?->name ?? 'Unknown';
        $date    = $this->shift->closed_at?->format('M j, Y g:i A') ?? now()->format('M j, Y');

        return new Envelope(
            subject: "[{$this->tenant->name}] Shift Closed — {$cashier} · {$date}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.shift-closed-report');
    }
}
