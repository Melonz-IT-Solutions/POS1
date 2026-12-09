<?php

namespace App\Services;

use App\Models\CalendlyBooking;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CalendlyService
{
    private const BASE = 'https://api.calendly.com';

    private function client(): PendingRequest
    {
        return Http::baseUrl(self::BASE)
            ->withToken(config('services.calendly.token'))
            ->acceptJson()
            ->throw();
    }

    // ── User / organisation ───────────────────────────────────────────────────

    /**
     * Returns the authenticated user's URI and organisation URI.
     *
     * @return array{uri: string, organization: string}
     */
    public function currentUser(): array
    {
        $data = $this->client()->get('/users/me')->json('resource');

        return [
            'uri'          => $data['uri'],
            'organization' => $data['current_organization'],
        ];
    }

    // ── Webhook subscriptions ─────────────────────────────────────────────────

    /**
     * List all webhook subscriptions for the configured user/org scope.
     */
    public function listWebhookSubscriptions(): array
    {
        $userUri = config('services.calendly.user_uri');
        $org     = config('services.calendly.organization_uri');

        $params = $org
            ? ['scope' => 'organization', 'organization' => $org]
            : ['scope' => 'user', 'user' => $userUri];

        return $this->client()
            ->get('/webhook_subscriptions', $params)
            ->json('collection') ?? [];
    }

    /**
     * Create a webhook subscription for invitee.created and invitee.canceled.
     */
    public function createWebhookSubscription(string $callbackUrl): array
    {
        $userUri = config('services.calendly.user_uri');
        $org     = config('services.calendly.organization_uri');

        $payload = [
            'url'    => $callbackUrl,
            'events' => ['invitee.created', 'invitee.canceled'],
        ];

        if ($org) {
            $payload['scope']        = 'organization';
            $payload['organization'] = $org;
        } else {
            $payload['scope'] = 'user';
            $payload['user']  = $userUri;
        }

        if ($signingKey = config('services.calendly.webhook_signing_key')) {
            $payload['signing_key'] = $signingKey;
        }

        return $this->client()
            ->post('/webhook_subscriptions', $payload)
            ->json('resource') ?? [];
    }

    /**
     * Delete a webhook subscription by its URI.
     */
    public function deleteWebhookSubscription(string $subscriptionUri): void
    {
        $uuid = basename($subscriptionUri);
        $this->client()->delete("/webhook_subscriptions/{$uuid}");
    }

    // ── Events (for sync) ─────────────────────────────────────────────────────

    /**
     * List scheduled events for the user/org, ordered by created_at desc.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listEvents(int $days = 30): array
    {
        $userUri = config('services.calendly.user_uri');
        $org     = config('services.calendly.organization_uri');

        $params = [
            'min_start_time' => now()->subDays($days)->toIso8601String(),
            'max_start_time' => now()->addYear()->toIso8601String(),
            'count'          => 100,
            'sort'           => 'start_time:desc',
        ];

        if ($org) {
            $params['organization'] = $org;
        } else {
            $params['user'] = $userUri;
        }

        $events = [];
        $url    = '/scheduled_events';

        do {
            $response      = $this->client()->get($url, $params)->json();
            $events        = array_merge($events, $response['collection'] ?? []);
            $nextPageToken = $response['pagination']['next_page_token'] ?? null;
            $params        = $nextPageToken ? ['page_token' => $nextPageToken] : [];
            $url           = '/scheduled_events';
        } while ($nextPageToken);

        return $events;
    }

    /**
     * Get all invitees for a given event URI.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getInviteesForEvent(string $eventUri): array
    {
        $uuid     = basename($eventUri);
        $response = $this->client()->get("/scheduled_events/{$uuid}/invitees")->json();

        return $response['collection'] ?? [];
    }

    // ── Sync ──────────────────────────────────────────────────────────────────

    /**
     * Pull recent events from Calendly API and upsert into the local database.
     * Returns the number of bookings created or updated.
     */
    public function syncBookings(int $days = 30): int
    {
        $synced = 0;
        $events = $this->listEvents($days);

        foreach ($events as $event) {
            try {
                $invitees = $this->getInviteesForEvent($event['uri']);

                foreach ($invitees as $invitee) {
                    $this->upsertFromApiPayload($event, $invitee);
                    $synced++;
                }
            } catch (\Throwable $e) {
                Log::warning('[calendly] sync error for event', [
                    'event_uri' => $event['uri'] ?? null,
                    'error'     => $e->getMessage(),
                ]);
            }
        }

        return $synced;
    }

    /**
     * Upsert a booking from raw API event + invitee objects (not webhook payload).
     */
    public function upsertFromApiPayload(array $event, array $invitee): CalendlyBooking
    {
        $status = match ($event['status'] ?? 'active') {
            'canceled'  => 'canceled',
            'completed' => 'completed',
            default     => 'scheduled',
        };

        // If the invitee itself was canceled, that overrides the event status.
        if (($invitee['status'] ?? '') === 'canceled') {
            $status = 'canceled';
        }

        return CalendlyBooking::updateOrCreate(
            ['calendly_invitee_uri' => $invitee['uri']],
            [
                'invitee_name'       => $invitee['name'],
                'invitee_email'      => $invitee['email'],
                'event_type_name'    => $event['name'] ?? ($invitee['event_type'] ?? 'Unknown'),
                'starts_at'          => Carbon::parse($event['start_time']),
                'ends_at'            => Carbon::parse($event['end_time']),
                'status'             => $status,
                'calendly_event_uri' => $event['uri'],
                'cancel_url'         => $invitee['cancel_url'] ?? null,
                'reschedule_url'     => $invitee['reschedule_url'] ?? null,
                'raw_payload'        => ['event' => $event, 'invitee' => $invitee],
            ]
        );
    }

    // ── Webhook signature verification ────────────────────────────────────────

    /**
     * Verify the Calendly webhook signature.
     * Throws an exception if the signature is invalid.
     *
     * @throws \RuntimeException
     */
    public function verifyWebhookSignature(string $rawPayload, string $signatureHeader): void
    {
        $signingKey = config('services.calendly.webhook_signing_key');

        if (empty($signingKey)) {
            // No key configured — skip verification (development mode).
            return;
        }

        if (empty($signatureHeader)) {
            throw new \RuntimeException('Missing Calendly signature header.');
        }

        // Calendly sends: "t=<timestamp>,v1=<hmac>"
        $parts = [];
        foreach (explode(',', $signatureHeader) as $part) {
            $segments = explode('=', $part, 2);
            if (count($segments) === 2) {
                [$k, $v]   = $segments;
                $parts[$k] = $v;
            }
        }

        if (empty($parts['t']) || empty($parts['v1'])) {
            throw new \RuntimeException('Missing Calendly signature components.');
        }

        $timestamp = $parts['t'];
        $expected  = $parts['v1'];

        // Reject timestamps older than 5 minutes to prevent replay attacks.
        if (abs(time() - (int) $timestamp) > 300) {
            throw new \RuntimeException('Calendly webhook timestamp is too old (possible replay).');
        }

        $computed = hash_hmac('sha256', "{$timestamp}.{$rawPayload}", $signingKey);

        if (! hash_equals($computed, $expected)) {
            throw new \RuntimeException('Calendly webhook signature mismatch.');
        }
    }
}
