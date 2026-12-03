<?php

namespace App\Services;

use App\Jobs\DispatchOutboundWebhook;
use App\Models\WebhookEndpoint;

/**
 * Dispatches outbound webhook jobs to all active tenant endpoints
 * that subscribe to the given event.
 */
class WebhookDispatchService
{
    public const EVENTS = [
        'sale.completed',
        'sale.voided',
        'sale.refunded',
    ];

    /**
     * Fan-out to all active endpoints listening to this event.
     */
    public function dispatch(string $event, array $payload): void
    {
        $endpoints = WebhookEndpoint::where('is_active', true)->get();

        foreach ($endpoints as $endpoint) {
            if ($endpoint->listensTo($event)) {
                DispatchOutboundWebhook::dispatch(
                    endpointId: $endpoint->id,
                    event:      $event,
                    payload:    $payload,
                );
            }
        }
    }
}
