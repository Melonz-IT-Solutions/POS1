<?php

use App\Models\CalendlyBooking;
use App\Services\CalendlyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeCalendlySignature(string $rawPayload, string $key, int $timestamp): string
{
    $computed = hash_hmac('sha256', "{$timestamp}.{$rawPayload}", $key);
    return "t={$timestamp},v1={$computed}";
}

function calendlyInviteeCreatedPayload(array $overrides = []): array
{
    return array_merge([
        'event'   => 'invitee.created',
        'payload' => [
            'uri'           => 'https://api.calendly.com/scheduled_events/EVT-001/invitees/INV-001',
            'name'          => 'Juan Dela Cruz',
            'email'         => 'juan@example.com',
            'status'        => 'active',
            'cancel_url'    => 'https://calendly.com/cancellations/EVT-001',
            'reschedule_url' => 'https://calendly.com/reschedulings/EVT-001',
            'scheduled_event' => [
                'uri'        => 'https://api.calendly.com/scheduled_events/EVT-001',
                'name'       => 'Free Trial',
                'start_time' => '2026-12-20T09:00:00Z',
                'end_time'   => '2026-12-20T10:00:00Z',
            ],
        ],
    ], $overrides);
}

function calendlyInviteeCanceledPayload(array $overrides = []): array
{
    return array_merge([
        'event'   => 'invitee.canceled',
        'payload' => [
            'uri'           => 'https://api.calendly.com/scheduled_events/EVT-001/invitees/INV-001',
            'name'          => 'Juan Dela Cruz',
            'email'         => 'juan@example.com',
            'status'        => 'canceled',
            'cancel_url'    => 'https://calendly.com/cancellations/EVT-001',
            'reschedule_url' => 'https://calendly.com/reschedulings/EVT-001',
            'scheduled_event' => [
                'uri'        => 'https://api.calendly.com/scheduled_events/EVT-001',
                'name'       => 'Free Trial',
                'start_time' => '2026-12-20T09:00:00Z',
                'end_time'   => '2026-12-20T10:00:00Z',
            ],
        ],
    ], $overrides);
}

function postCalendlyWebhook(array $payload, string $signatureHeader = ''): \Illuminate\Testing\TestResponse
{
    $json = json_encode($payload);
    return test()->postJson('/webhooks/calendly', $payload, [
        'Calendly-Webhook-Signature' => $signatureHeader,
        'Content-Type'               => 'application/json',
    ]);
}

// ── Tests ─────────────────────────────────────────────────────────────────────

describe('CalendlyWebhook — invitee.created', function () {

    it('creates a booking record when invitee.created is received', function () {
        // No signing key configured — signature verification is skipped.
        config(['services.calendly.webhook_signing_key' => null]);

        $payload = calendlyInviteeCreatedPayload();

        postCalendlyWebhook($payload)->assertOk();

        expect(CalendlyBooking::count())->toBe(1);
        $b = CalendlyBooking::first();
        expect($b->invitee_name)->toBe('Juan Dela Cruz');
        expect($b->invitee_email)->toBe('juan@example.com');
        expect($b->status)->toBe('scheduled');
        expect($b->calendly_invitee_uri)->toBe('https://api.calendly.com/scheduled_events/EVT-001/invitees/INV-001');
    });

    it('is idempotent — duplicate invitee.created does not create a second record', function () {
        config(['services.calendly.webhook_signing_key' => null]);

        $payload = calendlyInviteeCreatedPayload();

        postCalendlyWebhook($payload)->assertOk();
        postCalendlyWebhook($payload)->assertOk();

        expect(CalendlyBooking::count())->toBe(1);
    });

});

describe('CalendlyWebhook — invitee.canceled', function () {

    it('marks an existing booking as canceled', function () {
        config(['services.calendly.webhook_signing_key' => null]);

        // Create the booking first via the created event.
        postCalendlyWebhook(calendlyInviteeCreatedPayload())->assertOk();

        expect(CalendlyBooking::first()->status)->toBe('scheduled');

        // Now cancel it.
        postCalendlyWebhook(calendlyInviteeCanceledPayload())->assertOk();

        expect(CalendlyBooking::first()->status)->toBe('canceled');
        expect(CalendlyBooking::count())->toBe(1);
    });

    it('creates a canceled booking if invitee.created was never received', function () {
        config(['services.calendly.webhook_signing_key' => null]);

        postCalendlyWebhook(calendlyInviteeCanceledPayload())->assertOk();

        expect(CalendlyBooking::count())->toBe(1);
        expect(CalendlyBooking::first()->status)->toBe('canceled');
    });

});

describe('CalendlyWebhook — signature verification', function () {

    it('returns 403 when signature is missing and a signing key is configured', function () {
        config(['services.calendly.webhook_signing_key' => 'secret-key']);

        postCalendlyWebhook(calendlyInviteeCreatedPayload(), '')->assertForbidden();

        expect(CalendlyBooking::count())->toBe(0);
    });

    it('returns 403 when HMAC does not match', function () {
        config(['services.calendly.webhook_signing_key' => 'secret-key']);

        $payload   = json_encode(calendlyInviteeCreatedPayload());
        $timestamp = time();
        // Build signature with wrong key
        $badSig = makeCalendlySignature($payload, 'wrong-key', $timestamp);

        postCalendlyWebhook(calendlyInviteeCreatedPayload(), $badSig)->assertForbidden();
    });

    it('accepts a valid HMAC signature', function () {
        $key     = 'correct-secret-key';
        config(['services.calendly.webhook_signing_key' => $key]);

        $payload   = calendlyInviteeCreatedPayload();
        $rawJson   = json_encode($payload);
        $timestamp = time();
        $sig       = makeCalendlySignature($rawJson, $key, $timestamp);

        // Post with the raw JSON body and correct signature
        $response = test()->call('POST', '/webhooks/calendly', [], [], [], [
            'HTTP_Calendly-Webhook-Signature' => $sig,
            'CONTENT_TYPE'                    => 'application/json',
        ], $rawJson);

        $response->assertOk();
        expect(CalendlyBooking::count())->toBe(1);
    });

    it('returns 403 for a replay attack (timestamp older than 5 min)', function () {
        $key     = 'correct-secret-key';
        config(['services.calendly.webhook_signing_key' => $key]);

        $payload   = json_encode(calendlyInviteeCreatedPayload());
        $oldTimestamp = time() - 400; // > 300 seconds ago
        $sig = makeCalendlySignature($payload, $key, $oldTimestamp);

        $response = test()->call('POST', '/webhooks/calendly', [], [], [], [
            'HTTP_Calendly-Webhook-Signature' => $sig,
            'CONTENT_TYPE'                    => 'application/json',
        ], $payload);

        $response->assertForbidden();
    });

});

describe('CalendlyWebhook — unknown event types', function () {

    it('returns 200 for unknown event types without creating a booking', function () {
        config(['services.calendly.webhook_signing_key' => null]);

        postCalendlyWebhook(['event' => 'routing_form.submission', 'payload' => []])->assertOk();

        expect(CalendlyBooking::count())->toBe(0);
    });

});
