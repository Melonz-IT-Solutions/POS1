<?php

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\WebhookEvent as WebhookEventDTO;
use App\Exceptions\InvalidWebhookSignatureException;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WebhookLog;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeWebhookSuperAdmin(): User
{
    return User::allTenants()->create([
        'name'              => 'Super Admin',
        'email'             => 'sa-webhook@test.com',
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'is_super_admin'    => true,
    ]);
}

function makeWebhookTenant(string $slug): Tenant
{
    return Tenant::create(['name' => "Store {$slug}", 'slug' => $slug, 'status' => 'active']);
}

function fakeGateway(WebhookEventDTO $event): void
{
    $mock = Mockery::mock(PaymentGatewayInterface::class);
    $mock->shouldReceive('constructWebhookEvent')->andReturn($event);
    app()->instance(PaymentGatewayInterface::class, $mock);
}

function fakeGatewayThrows(InvalidWebhookSignatureException $e): void
{
    $mock = Mockery::mock(PaymentGatewayInterface::class);
    $mock->shouldReceive('constructWebhookEvent')->andThrow($e);
    app()->instance(PaymentGatewayInterface::class, $mock);
}

// Xendit sends the invoice object directly (flat structure, no data.attributes nesting).
function buildRawPayload(string $eventId, string $eventType, int $tenantId, int $planId): array
{
    // Map internal event type back to a Xendit status for the payload.
    $status = match ($eventType) {
        'payment.paid'   => 'PAID',
        'payment.failed' => 'EXPIRED',
        default          => strtoupper($eventType),
    };

    return [
        'id'              => $eventId,
        'external_id'     => "pos1-{$tenantId}-test",
        'status'          => $status,
        'amount'          => 999.00,   // pesos
        'currency'        => 'PHP',
        'payment_channel' => 'GCASH',
        'metadata'        => [
            'tenant_id' => (string) $tenantId,
            'plan_id'   => (string) $planId,
            'interval'  => 'monthly',
        ],
    ];
}

// ── Webhook logging ────────────────────────────────────────────────────────────

it('creates a WebhookLog record for every incoming event', function () {
    $tenant = makeWebhookTenant('wl-create');
    $plan   = Plan::create([
        'code' => 'wl-pro', 'name' => 'WL Pro',
        'price_monthly' => 99900, 'price_yearly' => 999900,
        'max_products' => 100, 'max_users' => 5, 'is_active' => true, 'sort_order' => 1,
    ]);

    $raw = buildRawPayload('evt_001', 'payment.paid', $tenant->id, $plan->id);

    fakeGateway(new WebhookEventDTO(
        type:             'payment.paid',
        gatewayPaymentId: 'pay_test_001',
        gatewaySessionId: 'cs_test_001',
        amount:           99900,
        currency:         'PHP',
        paymentMethod:    'card',
        metadata:         ['tenant_id' => (string) $tenant->id, 'plan_id' => (string) $plan->id, 'interval' => 'monthly'],
    ));

    $this->postJson(route('webhooks.xendit'), $raw);

    expect(WebhookLog::count())->toBe(1);

    $log = WebhookLog::first();
    expect($log->event_type)->toBe('payment.paid');
    expect($log->gateway_event_id)->toBe('evt_001');
    expect($log->tenant_id)->toBe($tenant->id);
    expect($log->gateway)->toBe('xendit');
});

it('marks the log as processed after successful handling', function () {
    $tenant = makeWebhookTenant('wl-processed');
    $plan   = Plan::create([
        'code' => 'wl-pro2', 'name' => 'WL Pro2',
        'price_monthly' => 99900, 'price_yearly' => 999900,
        'max_products' => 100, 'max_users' => 5, 'is_active' => true, 'sort_order' => 1,
    ]);

    $raw = buildRawPayload('evt_002', 'payment.paid', $tenant->id, $plan->id);

    fakeGateway(new WebhookEventDTO(
        type:             'payment.paid',
        gatewayPaymentId: 'pay_test_002',
        gatewaySessionId: 'cs_test_002',
        amount:           99900,
        currency:         'PHP',
        paymentMethod:    'card',
        metadata:         ['tenant_id' => (string) $tenant->id, 'plan_id' => (string) $plan->id, 'interval' => 'monthly'],
    ));

    $this->postJson(route('webhooks.xendit'), $raw);

    $log = WebhookLog::first();
    expect($log->status)->toBe('processed');
    expect($log->processed_at)->not->toBeNull();
});

it('marks the log as failed when the handler throws', function () {
    $tenant = makeWebhookTenant('wl-failed');

    $raw = ['data' => ['id' => 'evt_003', 'attributes' => ['type' => 'payment.paid', 'data' => ['id' => '', 'attributes' => ['amount' => 0, 'currency' => 'PHP', 'metadata' => ['tenant_id' => (string) $tenant->id], 'source' => []]]]]];

    // Make the subscription service throw by injecting a broken mock
    $gatewayMock = Mockery::mock(PaymentGatewayInterface::class);
    $gatewayMock->shouldReceive('constructWebhookEvent')->andReturn(
        new WebhookEventDTO(
            type: 'payment.paid', gatewayPaymentId: '', gatewaySessionId: '',
            amount: 0, currency: 'PHP', paymentMethod: null,
            metadata: ['tenant_id' => (string) $tenant->id],
        )
    );
    app()->instance(PaymentGatewayInterface::class, $gatewayMock);

    $subMock = Mockery::mock(SubscriptionService::class);
    $subMock->shouldReceive('handleWebhookEvent')->andThrow(new \RuntimeException('Simulated failure'));
    app()->instance(SubscriptionService::class, $subMock);

    $this->postJson(route('webhooks.xendit'), $raw);

    $log = WebhookLog::first();
    expect($log->status)->toBe('failed');
    expect($log->error)->toContain('Simulated failure');
});

it('skips processing duplicate gateway_event_id that is already processed', function () {
    $tenant = makeWebhookTenant('wl-idempotent');

    // Pre-seed a processed log with the same event ID.
    WebhookLog::create([
        'gateway'          => 'xendit',
        'gateway_event_id' => 'evt_dupe',
        'event_type'       => 'payment.paid',
        'tenant_id'        => $tenant->id,
        'status'           => 'processed',
        'payload'          => ['data' => []],
        'processed_at'     => now(),
    ]);

    $plan = Plan::create([
        'code' => 'wl-pro3', 'name' => 'WL Pro3',
        'price_monthly' => 99900, 'price_yearly' => 999900,
        'max_products' => 100, 'max_users' => 5, 'is_active' => true, 'sort_order' => 1,
    ]);
    $raw = buildRawPayload('evt_dupe', 'payment.paid', $tenant->id, $plan->id);

    fakeGateway(new WebhookEventDTO(
        type: 'payment.paid', gatewayPaymentId: 'pay_dupe', gatewaySessionId: 'cs_dupe',
        amount: 99900, currency: 'PHP', paymentMethod: 'card',
        metadata: ['tenant_id' => (string) $tenant->id, 'plan_id' => (string) $plan->id, 'interval' => 'monthly'],
    ));

    $this->postJson(route('webhooks.xendit'), $raw)->assertStatus(200);

    // No new log should have been created.
    expect(WebhookLog::count())->toBe(1);
});

it('stores the full raw payload in the log', function () {
    $tenant = makeWebhookTenant('wl-payload');
    $plan   = Plan::create([
        'code' => 'wl-pro4', 'name' => 'WL Pro4',
        'price_monthly' => 99900, 'price_yearly' => 999900,
        'max_products' => 100, 'max_users' => 5, 'is_active' => true, 'sort_order' => 1,
    ]);

    $raw = buildRawPayload('evt_payload', 'payment.paid', $tenant->id, $plan->id);

    fakeGateway(new WebhookEventDTO(
        type: 'payment.paid', gatewayPaymentId: 'pay_p', gatewaySessionId: 'cs_p',
        amount: 99900, currency: 'PHP', paymentMethod: 'card',
        metadata: ['tenant_id' => (string) $tenant->id, 'plan_id' => (string) $plan->id, 'interval' => 'monthly'],
    ));

    $this->postJson(route('webhooks.xendit'), $raw);

    $log = WebhookLog::first();
    expect($log->payload)->toBeArray();
    expect($log->payload['id'])->toBe('evt_payload');
});

// ── Super-admin views ─────────────────────────────────────────────────────────

it('super-admin can view webhook logs index', function () {
    $sa = makeWebhookSuperAdmin();

    WebhookLog::create([
        'gateway' => 'xendit', 'event_type' => 'payment.paid',
        'status' => 'processed', 'payload' => ['data' => []], 'processed_at' => now(),
    ]);

    $this->withoutVite();
    $this->actingAs($sa)
        ->get(route('super-admin.webhook-logs.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('super-admin/WebhookLogs')
            ->has('logs.data', 1)
        );
});

it('super-admin can filter logs by status', function () {
    $sa = makeWebhookSuperAdmin();

    WebhookLog::create(['gateway' => 'xendit', 'event_type' => 'payment.paid', 'status' => 'processed', 'payload' => [], 'processed_at' => now()]);
    WebhookLog::create(['gateway' => 'xendit', 'event_type' => 'payment.failed', 'status' => 'failed', 'payload' => []]);

    $this->withoutVite();
    $this->actingAs($sa)
        ->get(route('super-admin.webhook-logs.index', ['status' => 'failed']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('logs.data', 1));
});

it('super-admin can view a single webhook log', function () {
    $sa = makeWebhookSuperAdmin();

    $log = WebhookLog::create([
        'gateway' => 'xendit', 'gateway_event_id' => 'evt_show',
        'event_type' => 'payment.paid', 'status' => 'processed',
        'payload' => ['data' => ['id' => 'evt_show']], 'processed_at' => now(),
    ]);

    $this->withoutVite();
    $this->actingAs($sa)
        ->get(route('super-admin.webhook-logs.show', $log))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('super-admin/WebhookLogShow')
            ->where('log.id', $log->id)
            ->where('log.gateway_event_id', 'evt_show')
        );
});
