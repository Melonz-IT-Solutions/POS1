<?php

namespace App\Jobs;

use App\Models\WebhookEndpoint;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DispatchOutboundWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $backoff = 60; // seconds between retries

    public function __construct(
        public readonly int    $endpointId,
        public readonly string $event,
        public readonly array  $payload,
    ) {}

    public function handle(): void
    {
        $endpoint = WebhookEndpoint::allTenants()->find($this->endpointId);

        if (! $endpoint || ! $endpoint->is_active) {
            return;
        }

        $body      = json_encode($this->payload);
        $signature = hash_hmac('sha256', $body, $endpoint->secret);

        try {
            Http::withHeaders([
                'Content-Type'       => 'application/json',
                'X-POS1-Event'       => $this->event,
                'X-POS1-Signature'   => 'sha256=' . $signature,
            ])
                ->timeout(10)
                ->post($endpoint->url, $this->payload);
        } catch (\Throwable $e) {
            Log::warning("[webhook-out] delivery failed endpoint={$this->endpointId} event={$this->event}: {$e->getMessage()}");
            $this->fail($e);
        }
    }
}
