<?php

use App\Models\Tenant;
use App\Services\TenantContext;
use App\Services\TenantSequenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function makeTenant(string $slug): Tenant
{
    return Tenant::create(['name' => "Store {$slug}", 'slug' => $slug, 'status' => 'active']);
}

// ── Sequential uniqueness ─────────────────────────────────────────────────────

it('issues sequential gapless receipt numbers within a tenant', function () {
    $tenant  = makeTenant('seq-test');
    $service = app(TenantSequenceService::class);
    $date    = now()->format('Ymd');

    $values = DB::transaction(function () use ($service, $tenant, $date) {
        return [
            $service->next($tenant->id, 'receipt', $date),
            $service->next($tenant->id, 'receipt', $date),
            $service->next($tenant->id, 'receipt', $date),
        ];
    });

    expect($values)->toBe([1, 2, 3]);
});

it('issues independent sequences per type', function () {
    $tenant  = makeTenant('type-test');
    $service = app(TenantSequenceService::class);
    $date    = now()->format('Ymd');

    $receipt = DB::transaction(fn () => $service->next($tenant->id, 'receipt', $date));
    $po      = DB::transaction(fn () => $service->next($tenant->id, 'po', $date));

    expect($receipt)->toBe(1);
    expect($po)->toBe(1);
});

it('issues independent sequences per tenant', function () {
    $tenantA = makeTenant('iso-a');
    $tenantB = makeTenant('iso-b');
    $service = app(TenantSequenceService::class);
    $date    = now()->format('Ymd');

    $a1 = DB::transaction(fn () => $service->next($tenantA->id, 'receipt', $date));
    $b1 = DB::transaction(fn () => $service->next($tenantB->id, 'receipt', $date));
    $a2 = DB::transaction(fn () => $service->next($tenantA->id, 'receipt', $date));

    expect($a1)->toBe(1);
    expect($b1)->toBe(1);
    expect($a2)->toBe(2);
});

// ── Formatted receipt numbers ─────────────────────────────────────────────────

it('formats receipt numbers with prefix and date', function () {
    $tenant  = makeTenant('fmt-test');
    $service = app(TenantSequenceService::class);

    $number = DB::transaction(fn () => $service->nextReceipt($tenant->id, 'OR'));

    $date = now()->format('Ymd');
    expect($number)->toBe("OR-{$date}-00001");
});

it('formats hold receipt numbers with suffix', function () {
    $tenant  = makeTenant('hold-test');
    $service = app(TenantSequenceService::class);

    $number = DB::transaction(fn () => $service->nextReceipt($tenant->id, 'OR', 'HOLD'));

    $date = now()->format('Ymd');
    expect($number)->toBe("OR-HOLD-{$date}-00001");
});

it('formats po numbers', function () {
    $tenant  = makeTenant('po-test');
    $service = app(TenantSequenceService::class);

    $number = DB::transaction(fn () => $service->nextPo($tenant->id));

    $date = now()->format('Ymd');
    expect($number)->toBe("PO-{$date}-0001");
});

// ── Idempotent insertOrIgnore ─────────────────────────────────────────────────

it('handles concurrent insert races gracefully via insertOrIgnore', function () {
    // Simulate two calls that would race to create the first row.
    // In a real concurrent test harness you'd use multiple processes;
    // here we verify the counter logic is correct by pre-inserting the row
    // and then calling next() — it must still return an incrementing value.
    $tenant  = makeTenant('race-test');
    $service = app(TenantSequenceService::class);
    $date    = now()->format('Ymd');

    // Pre-seed the row as if another request created it first with next_val=5.
    DB::table('tenant_sequences')->insert([
        'tenant_id'  => $tenant->id,
        'type'       => 'receipt',
        'date'       => $date,
        'next_val'   => 5,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $val = DB::transaction(fn () => $service->next($tenant->id, 'receipt', $date));

    // Should pick up from where the pre-seeded row left off.
    expect($val)->toBe(5);

    $val2 = DB::transaction(fn () => $service->next($tenant->id, 'receipt', $date));
    expect($val2)->toBe(6);
});

// ── Tenant context integration ────────────────────────────────────────────────

it('TenantContext::runAs scopes queries correctly', function () {
    $tenantA = makeTenant('ctx-a');
    $tenantB = makeTenant('ctx-b');
    $context = app(TenantContext::class);

    $context->set($tenantA);
    \App\Models\Category::create(['name' => 'Cat A', 'slug' => 'cat-a', 'is_active' => true]);

    $context->set($tenantB);
    \App\Models\Category::create(['name' => 'Cat B', 'slug' => 'cat-b', 'is_active' => true]);

    $result = $context->runAs($tenantA, fn () => \App\Models\Category::pluck('name')->toArray());

    expect($result)->toContain('Cat A');
    expect($result)->not->toContain('Cat B');

    // Context should be restored to tenantB after runAs.
    expect($context->current()->id)->toBe($tenantB->id);
});
