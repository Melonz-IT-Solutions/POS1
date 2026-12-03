<?php

use App\Jobs\NotifyTelegramSale;
use App\Jobs\NotifyTelegramShiftClosed;
use App\Jobs\NotifyTelegramShiftOpened;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeTelegramTenant(string $slug): array
{
    $tenant = Tenant::create([
        'name'   => 'Telegram Store',
        'slug'   => $slug,
        'status' => 'active',
    ]);
    app(TenantContext::class)->set($tenant);

    $user = User::allTenants()->create([
        'name'              => 'Owner',
        'email'             => "owner-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $user->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $user->id]);

    return ['tenant' => $tenant, 'user' => $user];
}

function configureTelegram(bool $sales = true, bool $shifts = true): void
{
    Setting::set('telegram_bot_token',    'test-bot-token-123', 'notifications', 'Telegram Bot Token');
    Setting::set('telegram_chat_id',      '-100123456789',      'notifications', 'Telegram Chat ID');
    Setting::set('telegram_notify_sales', $sales ? 'true' : 'false', 'notifications', 'Notify on New Sale');
    Setting::set('telegram_notify_shifts', $shifts ? 'true' : 'false', 'notifications', 'Notify on Shift Open/Close');
}

function makeTelegramSale(Tenant $tenant, User $user): Sale
{
    return Sale::create([
        'tenant_id'        => $tenant->id,
        'receipt_number'   => 'OR-20261128-00001',
        'cashier_id'       => $user->id,
        'status'           => 'completed',
        'subtotal'         => 10000,
        'total_amount'     => 10000,
        'amount_tendered'  => 10000,
        'change_amount'    => 0,
        'discount_amount'  => 0,
        'vatable_sales'    => 8929,
        'vat_exempt_sales' => 0,
        'zero_rated_sales' => 0,
        'vat_amount'       => 1071,
    ]);
}

function makeTelegramShift(Tenant $tenant, User $user, bool $closed = false): Shift
{
    return Shift::create([
        'tenant_id'      => $tenant->id,
        'cashier_id'     => $user->id,
        'opened_at'      => now()->subHour(),
        'closed_at'      => $closed ? now() : null,
        'opening_float'  => 500000,
        'closing_cash'   => $closed ? 600000 : null,
        'expected_cash'  => $closed ? 600000 : null,
        'over_short'     => $closed ? 0 : null,
        'status'         => $closed ? 'closed' : 'open',
    ]);
}

// ── NotifyTelegramSale ────────────────────────────────────────────────────────

it('sale job skips when notify_sales setting is false', function () {
    ['tenant' => $tenant, 'user' => $user] = makeTelegramTenant('tg-sale-skip');
    configureTelegram(sales: false);
    $sale = makeTelegramSale($tenant, $user);

    Http::fake();

    (new NotifyTelegramSale($sale, $tenant->id))->handle(app(TenantContext::class));

    Http::assertNothingSent();
});

it('sale job skips when bot token or chat id is missing', function () {
    ['tenant' => $tenant, 'user' => $user] = makeTelegramTenant('tg-sale-no-token');
    Setting::set('telegram_notify_sales', 'true', 'notifications', 'Notify on New Sale');
    // token and chat_id NOT set
    $sale = makeTelegramSale($tenant, $user);

    Http::fake();

    (new NotifyTelegramSale($sale, $tenant->id))->handle(app(TenantContext::class));

    Http::assertNothingSent();
});

it('sale job sends message to telegram when fully configured', function () {
    ['tenant' => $tenant, 'user' => $user] = makeTelegramTenant('tg-sale-send');
    configureTelegram(sales: true);
    $sale = makeTelegramSale($tenant, $user);

    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);

    (new NotifyTelegramSale($sale, $tenant->id))->handle(app(TenantContext::class));

    Http::assertSent(function ($request) use ($sale) {
        return str_contains($request->url(), 'api.telegram.org')
            && str_contains($request->url(), 'test-bot-token-123')
            && str_contains($request->body(), $sale->receipt_number);
    });
});

it('sale job is tenant-isolated — uses per-tenant settings', function () {
    ['tenant' => $tenantA, 'user' => $userA] = makeTelegramTenant('tg-iso-a');
    configureTelegram(sales: true); // sets settings for tenantA

    // Switch to tenantB — no settings configured
    $tenantB = Tenant::create(['name' => 'Store B', 'slug' => 'tg-iso-b', 'status' => 'active']);
    app(TenantContext::class)->set($tenantB);
    $userB = User::allTenants()->create([
        'name'              => 'Owner B',
        'email'             => 'owner-tg-iso-b@test.com',
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenantB->id,
    ]);
    $userB->assignRole('Administrator');

    $sale = makeTelegramSale($tenantB, $userB);

    Http::fake();

    (new NotifyTelegramSale($sale, $tenantB->id))->handle(app(TenantContext::class));

    Http::assertNothingSent(); // tenantB has no Telegram settings
});

// ── NotifyTelegramShiftOpened ─────────────────────────────────────────────────

it('shift opened job skips when notify_shifts setting is false', function () {
    ['tenant' => $tenant, 'user' => $user] = makeTelegramTenant('tg-shift-open-skip');
    configureTelegram(shifts: false);
    $shift = makeTelegramShift($tenant, $user);

    Http::fake();

    (new NotifyTelegramShiftOpened($shift, $tenant->id))->handle(app(TenantContext::class));

    Http::assertNothingSent();
});

it('shift opened job sends message when configured', function () {
    ['tenant' => $tenant, 'user' => $user] = makeTelegramTenant('tg-shift-open-send');
    configureTelegram(shifts: true);
    $shift = makeTelegramShift($tenant, $user);

    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);

    (new NotifyTelegramShiftOpened($shift, $tenant->id))->handle(app(TenantContext::class));

    Http::assertSent(fn ($req) =>
        str_contains($req->url(), 'test-bot-token-123')
        && str_contains($req->body(), 'Shift Opened')
    );
});

// ── NotifyTelegramShiftClosed ─────────────────────────────────────────────────

it('shift closed job skips when notify_shifts setting is false', function () {
    ['tenant' => $tenant, 'user' => $user] = makeTelegramTenant('tg-shift-close-skip');
    configureTelegram(shifts: false);
    $shift = makeTelegramShift($tenant, $user, closed: true);

    Http::fake();

    (new NotifyTelegramShiftClosed($shift, $tenant->id))->handle(app(TenantContext::class));

    Http::assertNothingSent();
});

it('shift closed job sends message when configured', function () {
    ['tenant' => $tenant, 'user' => $user] = makeTelegramTenant('tg-shift-close-send');
    configureTelegram(shifts: true);
    $shift = makeTelegramShift($tenant, $user, closed: true);

    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);

    (new NotifyTelegramShiftClosed($shift, $tenant->id))->handle(app(TenantContext::class));

    Http::assertSent(fn ($req) =>
        str_contains($req->url(), 'test-bot-token-123')
        && str_contains($req->body(), 'Shift Closed')
    );
});

// ── Settings page includes notifications group ────────────────────────────────

it('settings index returns notifications group with telegram keys', function () {
    ['tenant' => $tenant, 'user' => $user] = makeTelegramTenant('tg-settings-page');

    // Seed the notification settings for this tenant
    configureTelegram(sales: false, shifts: false);

    $this->withoutVite();
    $this->actingAs($user)
        ->get(route('admin.settings.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('settings.notifications')
            ->where('settings.notifications.0.key', 'telegram_bot_token')
        );
});
