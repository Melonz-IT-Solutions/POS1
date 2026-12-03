<?php

use App\Mail\DailySalesReportMail;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeReportTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "Report Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $owner = User::create([
        'name'              => "Owner {$slug}",
        'email'             => "owner-{$slug}@report.test",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $owner->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $owner->id]);

    return ['tenant' => $tenant->fresh(['owner']), 'owner' => $owner];
}

function makeSaleForReport(Tenant $tenant, User $cashier, string $date, int $total = 10000): Sale
{
    $sale = Sale::create([
        'tenant_id'        => $tenant->id,
        'receipt_number'   => 'OR-' . uniqid(),
        'cashier_id'       => $cashier->id,
        'status'           => 'completed',
        'subtotal'         => $total,
        'total_amount'     => $total,
        'amount_tendered'  => $total,
        'change_amount'    => 0,
        'discount_amount'  => 0,
        'vatable_sales'    => $total,
        'vat_exempt_sales' => 0,
        'zero_rated_sales' => 0,
        'vat_amount'       => 0,
    ]);

    // Backdate the sale — created_at is not fillable, update directly.
    // Use full datetime string so SQLite BETWEEN comparisons work correctly.
    DB::table('sales')->where('id', $sale->id)->update([
        'created_at' => $date . ' 12:00:00',
        'updated_at' => $date . ' 12:00:00',
    ]);

    SaleItem::create([
        'tenant_id'    => $tenant->id,
        'sale_id'      => $sale->id,
        'product_name' => 'Test Product',
        'product_sku'  => 'SKU-001',
        'quantity'     => 2,
        'unit_price'   => $total / 2,
        'cost_price'   => 5000,
        'line_total'   => $total,
        'vat_amount'   => 0,
        'discount_amount' => 0,
    ]);

    SalePayment::create([
        'tenant_id'      => $tenant->id,
        'sale_id'        => $sale->id,
        'payment_method' => 'cash',
        'amount'         => $total,
    ]);

    return $sale;
}

// ── Command: skip tenants without report_email_enabled ───────────────────────

it('does not queue email for tenants where report_email_enabled is false', function () {
    Mail::fake();

    ['tenant' => $tenant, 'owner' => $owner] = makeReportTenant('rpt-disabled');
    Setting::set('report_email_enabled', 'false', 'notifications');

    $this->artisan('app:daily-sales-reports', ['--date' => now()->subDay()->toDateString()])
        ->assertSuccessful();

    Mail::assertNotQueued(DailySalesReportMail::class);
});

it('queues email for tenants with report_email_enabled = true', function () {
    Mail::fake();

    ['tenant' => $tenant, 'owner' => $owner] = makeReportTenant('rpt-enabled');
    Setting::set('report_email_enabled', 'true', 'notifications');

    $this->artisan('app:daily-sales-reports', ['--date' => now()->subDay()->toDateString()])
        ->assertSuccessful();

    Mail::assertQueued(DailySalesReportMail::class, fn ($m) =>
        $m->hasTo($owner->email)
    );
});

it('sends to custom report_email_address when set', function () {
    Mail::fake();

    ['tenant' => $tenant] = makeReportTenant('rpt-custom');
    Setting::set('report_email_enabled', 'true', 'notifications');
    Setting::set('report_email_address', 'reports@mybusiness.com', 'notifications');

    $this->artisan('app:daily-sales-reports', ['--date' => now()->subDay()->toDateString()])
        ->assertSuccessful();

    Mail::assertQueued(DailySalesReportMail::class, fn ($m) =>
        $m->hasTo('reports@mybusiness.com')
    );
});

it('skips tenant when report_email_enabled but owner has no email', function () {
    Mail::fake();

    $tenant = Tenant::create(['name' => 'No Owner Store', 'slug' => 'rpt-no-owner', 'status' => 'active']);
    app(TenantContext::class)->set($tenant);
    Setting::set('report_email_enabled', 'true', 'notifications');
    // No owner set

    $this->artisan('app:daily-sales-reports', ['--date' => now()->subDay()->toDateString()])
        ->assertSuccessful();

    Mail::assertNotQueued(DailySalesReportMail::class);
});

it('only sends to active tenants', function () {
    Mail::fake();

    $suspended = Tenant::create(['name' => 'Suspended Store', 'slug' => 'rpt-suspended', 'status' => 'suspended']);
    app(TenantContext::class)->set($suspended);
    $owner = User::create([
        'name' => 'Owner', 'email' => 'suspended@test.com',
        'password' => bcrypt('p'), 'email_verified_at' => now(),
        'status' => 'active', 'tenant_id' => $suspended->id,
    ]);
    $owner->assignRole('Administrator');
    $suspended->update(['owner_user_id' => $owner->id]);
    Setting::set('report_email_enabled', 'true', 'notifications');

    $this->artisan('app:daily-sales-reports', ['--date' => now()->subDay()->toDateString()])
        ->assertSuccessful();

    Mail::assertNotQueued(DailySalesReportMail::class);
});

// ── Stats computation ─────────────────────────────────────────────────────────

it('report stats include yesterday sales revenue and transaction count', function () {
    Mail::fake();

    ['tenant' => $tenant, 'owner' => $owner] = makeReportTenant('rpt-stats');
    Setting::set('report_email_enabled', 'true', 'notifications');

    $yesterday = now()->subDay()->toDateString();
    makeSaleForReport($tenant, $owner, $yesterday, 25000);
    makeSaleForReport($tenant, $owner, $yesterday, 15000);

    $this->artisan('app:daily-sales-reports', ['--date' => $yesterday])
        ->assertSuccessful();

    Mail::assertQueued(DailySalesReportMail::class, function ($m) {
        return $m->stats['revenue'] === 40000
            && $m->stats['transactions'] === 2;
    });
});

it('report stats include top products', function () {
    Mail::fake();

    ['tenant' => $tenant, 'owner' => $owner] = makeReportTenant('rpt-products');
    Setting::set('report_email_enabled', 'true', 'notifications');

    $yesterday = now()->subDay()->toDateString();
    makeSaleForReport($tenant, $owner, $yesterday, 20000);

    $this->artisan('app:daily-sales-reports', ['--date' => $yesterday])
        ->assertSuccessful();

    Mail::assertQueued(DailySalesReportMail::class, function ($m) {
        return count($m->stats['top_products']) > 0
            && $m->stats['top_products'][0]['name'] === 'Test Product';
    });
});

it('report stats include payment method breakdown', function () {
    Mail::fake();

    ['tenant' => $tenant, 'owner' => $owner] = makeReportTenant('rpt-payments');
    Setting::set('report_email_enabled', 'true', 'notifications');

    $yesterday = now()->subDay()->toDateString();
    makeSaleForReport($tenant, $owner, $yesterday, 20000);

    $this->artisan('app:daily-sales-reports', ['--date' => $yesterday])
        ->assertSuccessful();

    Mail::assertQueued(DailySalesReportMail::class, function ($m) {
        return count($m->stats['payment_methods']) > 0
            && $m->stats['payment_methods'][0]['method'] === 'cash';
    });
});

it('accepts --date option to run for a specific date', function () {
    Mail::fake();

    ['tenant' => $tenant, 'owner' => $owner] = makeReportTenant('rpt-date-opt');
    Setting::set('report_email_enabled', 'true', 'notifications');

    $specificDate = now()->subDays(3)->toDateString();
    makeSaleForReport($tenant, $owner, $specificDate, 5000);

    // Run for the specific date — should include the sale.
    $this->artisan('app:daily-sales-reports', ['--date' => $specificDate])
        ->assertSuccessful();

    Mail::assertQueued(DailySalesReportMail::class, fn ($m) =>
        $m->stats['transactions'] === 1
    );
});
