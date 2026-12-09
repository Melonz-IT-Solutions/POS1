<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\CalendlyBooking;
use App\Services\CalendlyService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class CalendlyWebhookController extends Controller
{
    public function __construct(private readonly CalendlyService $calendly) {}

    public function __invoke(Request $request): Response
    {
        $rawPayload       = $request->getContent();
        $signatureHeader  = $request->header('Calendly-Webhook-Signature', '');

        try {
            $this->calendly->verifyWebhookSignature($rawPayload, $signatureHeader);
        } catch (\RuntimeException $e) {
            Log::warning('[calendly] invalid webhook signature', ['error' => $e->getMessage()]);
            abort(403, $e->getMessage());
        }

        $payload   = json_decode($rawPayload, true) ?? [];
        $eventType = $payload['event'] ?? null;

        if (! in_array($eventType, ['invitee.created', 'invitee.canceled'], true)) {
            // Unknown event type — acknowledge without processing.
            return response('OK', 200);
        }

        $inviteeUri = $payload['payload']['uri'] ?? null;

        if (! $inviteeUri) {
            Log::warning('[calendly] webhook missing invitee URI', ['event' => $eventType]);
            return response('OK', 200);
        }

        // ── Idempotency: skip events we've already fully processed ───────────
        $existing = CalendlyBooking::where('calendly_invitee_uri', $inviteeUri)->first();

        if ($eventType === 'invitee.created' && $existing) {
            // Already recorded — nothing to do.
            return response('OK', 200);
        }

        try {
            match ($eventType) {
                'invitee.created'  => $this->handleCreated($payload),
                'invitee.canceled' => $this->handleCanceled($payload),
            };
        } catch (\Throwable $e) {
            Log::error('[calendly] webhook handler error', [
                'event' => $eventType,
                'error' => $e->getMessage(),
            ]);

            // Return 200 so Calendly doesn't retry indefinitely on application errors.
        }

        return response('OK', 200);
    }

    // ── Handlers ──────────────────────────────────────────────────────────────

    private function handleCreated(array $payload): void
    {
        $invitee  = $payload['payload'];
        $event    = $invitee['scheduled_event'] ?? [];

        CalendlyBooking::updateOrCreate(
            ['calendly_invitee_uri' => $invitee['uri']],
            [
                'invitee_name'       => $invitee['name'],
                'invitee_email'      => $invitee['email'],
                'event_type_name'    => $event['name'] ?? ($invitee['event_type'] ?? 'Free Trial'),
                'starts_at'          => Carbon::parse($event['start_time'] ?? now()),
                'ends_at'            => Carbon::parse($event['end_time'] ?? now()->addHour()),
                'status'             => 'scheduled',
                'calendly_event_uri' => $event['uri'] ?? '',
                'cancel_url'         => $invitee['cancel_url'] ?? null,
                'reschedule_url'     => $invitee['reschedule_url'] ?? null,
                'raw_payload'        => $payload,
            ]
        );
    }

    private function handleCanceled(array $payload): void
    {
        $invitee    = $payload['payload'];
        $inviteeUri = $invitee['uri'];

        $booking = CalendlyBooking::where('calendly_invitee_uri', $inviteeUri)->first();

        if ($booking) {
            $booking->update(['status' => 'canceled', 'raw_payload' => $payload]);
        } else {
            // Cancellation arrived before or without a creation event — create the record anyway.
            $event = $invitee['scheduled_event'] ?? [];

            CalendlyBooking::create([
                'invitee_name'       => $invitee['name'],
                'invitee_email'      => $invitee['email'],
                'event_type_name'    => $event['name'] ?? 'Free Trial',
                'starts_at'          => Carbon::parse($event['start_time'] ?? now()),
                'ends_at'            => Carbon::parse($event['end_time'] ?? now()->addHour()),
                'status'             => 'canceled',
                'calendly_event_uri' => $event['uri'] ?? '',
                'calendly_invitee_uri' => $inviteeUri,
                'cancel_url'         => $invitee['cancel_url'] ?? null,
                'reschedule_url'     => $invitee['reschedule_url'] ?? null,
                'raw_payload'        => $payload,
            ]);
        }
    }
}
