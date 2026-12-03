<?php

namespace App\Mail;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class DailySalesReportMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant  $tenant,
        public readonly Carbon  $reportDate,
        public readonly array   $stats,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Daily Sales Report — {$this->reportDate->format('M d, Y')} — {$this->tenant->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.daily-sales-report',
        );
    }
}
