<?php

use App\Mail\LowStockAlertMail;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeLowStockTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "Stock Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $admin = User::create([
        'name'              => "Admin {$slug}",
        'email'             => "admin-ls-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $admin->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $admin->id]);

    // Seed alert settings for this tenant
    Setting::set('low_stock_alerts_enabled', 'false', 'notifications', 'Low Stock Alert Email');
    Setting::set('low_stock_alert_email', '', 'notifications', 'Low Stock Alert Recipient');

    return ['tenant' => $tenant, 'admin' => $admin];
}

function makeLowStockProduct(int $tenantId, string $name, int $qty, int $minimum): Product
{
    return Product::create([
        'tenant_id'      => $tenantId,
        'name'           => $name,
        'sku'            => strtoupper(str_replace(' ', '-', $name)),
        'selling_price'  => 10000,
        'cost_price'     => 5000,
        'stock_quantity' => $qty,
        'minimum_stock'  => $minimum,
        'is_active'      => true,
        'track_stock'    => true,
    ]);
}

// ── Command tests ─────────────────────────────────────────────────────────────

it('sends no mail when alerts are disabled', function () {
    Mail::fake();

    ['tenant' => $tenant] = makeLowStockTenant('disabled');

    makeLowStockProduct($tenant->id, 'Widget A', 2, 5);

    // alerts disabled (default)
    $this->artisan('app:low-stock-alerts')->assertExitCode(0);

    Mail::assertNothingQueued();
});

it('sends mail when alerts are enabled and products are low', function () {
    Mail::fake();

    ['tenant' => $tenant, 'admin' => $admin] = makeLowStockTenant('low');

    Setting::set('low_stock_alerts_enabled', 'true');
    makeLowStockProduct($tenant->id, 'Widget B', 1, 10);

    $this->artisan('app:low-stock-alerts')->assertExitCode(0);

    Mail::assertQueued(LowStockAlertMail::class, fn ($m) =>
        $m->hasTo($admin->email)
    );
});

it('sends no mail when no products are low even if alerts are enabled', function () {
    Mail::fake();

    ['tenant' => $tenant] = makeLowStockTenant('healthy');

    Setting::set('low_stock_alerts_enabled', 'true');
    // stock_quantity(50) > minimum_stock(5) — not low
    makeLowStockProduct($tenant->id, 'Healthy Item', 50, 5);

    $this->artisan('app:low-stock-alerts')->assertExitCode(0);

    Mail::assertNothingQueued();
});

it('uses custom recipient email when set', function () {
    Mail::fake();

    ['tenant' => $tenant] = makeLowStockTenant('custom-email');

    Setting::set('low_stock_alerts_enabled', 'true');
    Setting::set('low_stock_alert_email', 'purchasing@example.com');
    makeLowStockProduct($tenant->id, 'Widget C', 0, 5);

    $this->artisan('app:low-stock-alerts')->assertExitCode(0);

    Mail::assertQueued(LowStockAlertMail::class, fn ($m) =>
        $m->hasTo('purchasing@example.com')
    );
});

it('falls back to owner email when custom address is blank', function () {
    Mail::fake();

    ['tenant' => $tenant, 'admin' => $admin] = makeLowStockTenant('fallback');

    Setting::set('low_stock_alerts_enabled', 'true');
    Setting::set('low_stock_alert_email', '');
    makeLowStockProduct($tenant->id, 'Widget D', 1, 10);

    $this->artisan('app:low-stock-alerts')->assertExitCode(0);

    Mail::assertQueued(LowStockAlertMail::class, fn ($m) =>
        $m->hasTo($admin->email)
    );
});

it('mail contains all low-stock products', function () {
    Mail::fake();

    ['tenant' => $tenant] = makeLowStockTenant('multi-low');

    Setting::set('low_stock_alerts_enabled', 'true');
    Setting::set('low_stock_alert_email', 'buyer@test.com');

    makeLowStockProduct($tenant->id, 'Item 1', 2, 10);
    makeLowStockProduct($tenant->id, 'Item 2', 0, 5);
    makeLowStockProduct($tenant->id, 'Item 3', 50, 5); // NOT low

    $this->artisan('app:low-stock-alerts')->assertExitCode(0);

    Mail::assertQueued(LowStockAlertMail::class, function ($m) {
        return $m->products->count() === 2;
    });
});

it('skips inactive tenants', function () {
    Mail::fake();

    $tenant = Tenant::create(['name' => 'Inactive', 'slug' => 'inactive-ls', 'status' => 'suspended']);
    app(TenantContext::class)->set($tenant);

    Setting::set('low_stock_alerts_enabled', 'true');
    makeLowStockProduct($tenant->id, 'Ghost Item', 0, 5);

    $this->artisan('app:low-stock-alerts')->assertExitCode(0);

    Mail::assertNothingQueued();
});

it('handles multiple tenants independently', function () {
    Mail::fake();

    ['tenant' => $t1] = makeLowStockTenant('multi-t1');
    Setting::set('low_stock_alerts_enabled', 'true');
    Setting::set('low_stock_alert_email', 'buyer1@test.com');
    makeLowStockProduct($t1->id, 'T1 Widget', 1, 10);

    ['tenant' => $t2] = makeLowStockTenant('multi-t2');
    // t2 has alerts disabled
    makeLowStockProduct($t2->id, 'T2 Widget', 1, 10);

    $this->artisan('app:low-stock-alerts')->assertExitCode(0);

    // Only one mail sent (t1)
    Mail::assertQueued(LowStockAlertMail::class, 1);
    Mail::assertQueued(LowStockAlertMail::class, fn ($m) =>
        $m->hasTo('buyer1@test.com')
    );
});

it('skips tenant with no owner and no custom email', function () {
    Mail::fake();

    $tenant = Tenant::create(['name' => 'No Owner', 'slug' => 'no-owner-ls', 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    Setting::set('low_stock_alerts_enabled', 'true');
    Setting::set('low_stock_alert_email', '');
    makeLowStockProduct($tenant->id, 'Orphan Widget', 0, 5);

    $this->artisan('app:low-stock-alerts')->assertExitCode(0);

    Mail::assertNothingQueued();
});
