<?php

namespace App\Mail;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class LowStockAlertMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  Tenant     $tenant
     * @param  Collection $products  Each item: {name, sku, stock_quantity, minimum_stock}
     */
    public function __construct(
        public readonly Tenant $tenant,
        public readonly Collection $products,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[{$this->tenant->name}] Low Stock Alert — {$this->products->count()} product(s) need restocking",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.low-stock-alert',
        );
    }
}
