<?php

use App\Jobs\DispatchOutboundWebhook;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WebhookEndpoint;
use App\Services\TenantContext;
use App\Services\WebhookDispatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeOutboundTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "Webhook Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $admin = User::create([
        'name'              => "Admin {$slug}",
        'email'             => "admin-wh-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $admin->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $admin->id]);

    return ['tenant' => $tenant, 'admin' => $admin];
}

function makeOutboundEndpoint(Tenant $tenant, array $events = ['sale.completed'], bool $active = true): WebhookEndpoint
{
    return WebhookEndpoint::create([
        'tenant_id'   => $tenant->id,
        'url'         => 'https://example.com/hook',
        'secret'      => 'test-secret-value',
        'events'      => $events,
        'is_active'   => $active,
        'description' => null,
    ]);
}

// ── WebhookDispatchService unit tests ─────────────────────────────────────────

it('fans out a job for each active endpoint subscribed to the event', function () {
    Queue::fake();

    ['tenant' => $tenant] = makeOutboundTenant('fan-out');

    makeOutboundEndpoint($tenant, ['sale.completed']);
    makeOutboundEndpoint($tenant, ['sale.voided']);
    makeOutboundEndpoint($tenant, ['sale.completed', 'sale.voided']);

    app(WebhookDispatchService::class)->dispatch('sale.completed', ['event' => 'sale.completed']);

    Queue::assertPushed(DispatchOutboundWebhook::class, 2);
});

it('does not dispatch jobs for inactive endpoints', function () {
    Queue::fake();

    ['tenant' => $tenant] = makeOutboundTenant('inactive');

    makeOutboundEndpoint($tenant, ['sale.completed'], active: false);

    app(WebhookDispatchService::class)->dispatch('sale.completed', ['event' => 'sale.completed']);

    Queue::assertNothingPushed();
});

it('does not dispatch a job when endpoint does not subscribe to the event', function () {
    Queue::fake();

    ['tenant' => $tenant] = makeOutboundTenant('no-sub');

    makeOutboundEndpoint($tenant, ['sale.voided']); // only voided, not completed

    app(WebhookDispatchService::class)->dispatch('sale.completed', ['event' => 'sale.completed']);

    Queue::assertNothingPushed();
});

it('dispatches to multiple endpoints for the same event', function () {
    Queue::fake();

    ['tenant' => $tenant] = makeOutboundTenant('multi');

    makeOutboundEndpoint($tenant, ['sale.completed']);
    makeOutboundEndpoint($tenant, ['sale.completed']);
    makeOutboundEndpoint($tenant, ['sale.completed']);

    app(WebhookDispatchService::class)->dispatch('sale.completed', ['event' => 'sale.completed']);

    Queue::assertPushed(DispatchOutboundWebhook::class, 3);
});

// ── DispatchOutboundWebhook job tests ─────────────────────────────────────────

it('sends HTTP POST with HMAC-SHA256 signature header', function () {
    Http::fake(['https://example.com/hook' => Http::response('', 200)]);

    ['tenant' => $tenant] = makeOutboundTenant('hmac');

    $endpoint = makeOutboundEndpoint($tenant, ['sale.completed']);

    $payload = ['event' => 'sale.completed', 'receipt_number' => 'POS-20261129-00001'];
    $job     = new DispatchOutboundWebhook($endpoint->id, 'sale.completed', $payload);
    $job->handle();

    Http::assertSent(function ($request) use ($payload) {
        $body      = json_encode($payload);
        $expected  = 'sha256=' . hash_hmac('sha256', $body, 'test-secret-value');
        return $request->hasHeader('X-POS1-Signature', $expected)
            && $request->hasHeader('X-POS1-Event', 'sale.completed');
    });
});

it('skips delivery when endpoint has been deactivated', function () {
    Http::fake();

    ['tenant' => $tenant] = makeOutboundTenant('skip-inactive');

    $endpoint = makeOutboundEndpoint($tenant, ['sale.completed'], active: false);

    $job = new DispatchOutboundWebhook($endpoint->id, 'sale.completed', ['event' => 'sale.completed']);
    $job->handle();

    Http::assertNothingSent();
});

it('skips delivery when endpoint no longer exists', function () {
    Http::fake();

    ['tenant' => $tenant] = makeOutboundTenant('skip-deleted');

    $endpoint = makeOutboundEndpoint($tenant);
    $id       = $endpoint->id;
    $endpoint->delete();

    $job = new DispatchOutboundWebhook($id, 'sale.completed', ['event' => 'sale.completed']);
    $job->handle();

    Http::assertNothingSent();
});

// ── Admin CRUD HTTP tests ──────────────────────────────────────────────────────

it('admin can list webhook endpoints', function () {
    $this->withoutVite();

    ['admin' => $admin, 'tenant' => $tenant] = makeOutboundTenant('list');

    makeOutboundEndpoint($tenant, ['sale.completed']);

    $this->actingAs($admin)
        ->get(route('admin.webhooks.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/WebhookEndpoints'));
});

it('admin can create a webhook endpoint', function () {
    $this->withoutVite();

    ['admin' => $admin] = makeOutboundTenant('create-ep');

    $this->actingAs($admin)
        ->post(route('admin.webhooks.store'), [
            'url'    => 'https://example.com/hook',
            'events' => ['sale.completed'],
        ])
        ->assertRedirect();

    expect(WebhookEndpoint::where('url', 'https://example.com/hook')->exists())->toBeTrue();
});

it('cashier cannot access webhook endpoints', function () {
    $this->withoutVite();

    ['tenant' => $tenant] = makeOutboundTenant('cashier-wh');

    $cashier = User::create([
        'name' => 'Cashier', 'email' => 'cashier-wh@test.com',
        'password' => bcrypt('p'), 'email_verified_at' => now(),
        'status' => 'active', 'tenant_id' => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    $this->actingAs($cashier)
        ->get(route('admin.webhooks.index'))
        ->assertForbidden();
});

it('admin can update a webhook endpoint', function () {
    $this->withoutVite();

    ['admin' => $admin, 'tenant' => $tenant] = makeOutboundTenant('update-ep');

    $endpoint = makeOutboundEndpoint($tenant, ['sale.completed']);

    $this->actingAs($admin)
        ->put(route('admin.webhooks.update', $endpoint), [
            'url'       => 'https://new-url.com/hook',
            'events'    => ['sale.voided'],
            'is_active' => false,
        ])
        ->assertRedirect();

    expect($endpoint->fresh()->url)->toBe('https://new-url.com/hook');
    expect($endpoint->fresh()->events)->toBe(['sale.voided']);
    expect($endpoint->fresh()->is_active)->toBeFalse();
});

it('admin can rotate the secret', function () {
    $this->withoutVite();

    ['admin' => $admin, 'tenant' => $tenant] = makeOutboundTenant('rotate');

    $endpoint  = makeOutboundEndpoint($tenant);
    $oldSecret = $endpoint->secret;

    $this->actingAs($admin)
        ->post(route('admin.webhooks.rotate-secret', $endpoint))
        ->assertRedirect();

    expect($endpoint->fresh()->secret)->not->toBe($oldSecret);
});

it('admin can delete a webhook endpoint', function () {
    $this->withoutVite();

    ['admin' => $admin, 'tenant' => $tenant] = makeOutboundTenant('delete-ep');

    $endpoint = makeOutboundEndpoint($tenant);

    $this->actingAs($admin)
        ->delete(route('admin.webhooks.destroy', $endpoint))
        ->assertRedirect();

    expect(WebhookEndpoint::find($endpoint->id))->toBeNull();
});
