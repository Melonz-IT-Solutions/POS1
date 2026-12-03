<?php

use App\Models\Plan;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OnboardingService;
use App\Services\TenantContext;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

beforeEach(function () {
    $this->tenant = Tenant::create([
        'name'   => 'Onboard Test Store',
        'slug'   => 'onboard-test',
        'status' => 'active',
    ]);
    app(TenantContext::class)->set($this->tenant);

    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->assignRole('Administrator');
    // Set owner so cashier_invited check doesn't count admin itself
    $this->tenant->update(['owner_user_id' => $this->admin->id]);
});

// ── OnboardingService::progress() ───────────────────────────────────────────

it('marks store_created step as always done', function () {
    $progress = app(OnboardingService::class)->progress($this->tenant);

    $step = collect($progress['steps'])->firstWhere('key', 'store_created');
    expect($step['done'])->toBeTrue();
});

it('marks product_added as done when a product exists', function () {
    expect(collect(app(OnboardingService::class)->progress($this->tenant)['steps'])
        ->firstWhere('key', 'product_added')['done'])->toBeFalse();

    Product::create([
        'tenant_id'    => $this->tenant->id,
        'name'         => 'Test Product',
        'sku'          => 'TEST-001',
        'price'        => 10000,
        'cost_price'   => 5000,
        'stock_quantity' => 10,
    ]);

    expect(collect(app(OnboardingService::class)->progress($this->tenant)['steps'])
        ->firstWhere('key', 'product_added')['done'])->toBeTrue();
});

it('marks first_sale as done when a sale exists', function () {
    expect(collect(app(OnboardingService::class)->progress($this->tenant)['steps'])
        ->firstWhere('key', 'first_sale')['done'])->toBeFalse();

    Sale::create([
        'tenant_id'      => $this->tenant->id,
        'receipt_number' => 'RCP-00001',
        'cashier_id'     => $this->admin->id,
        'status'         => 'completed',
        'subtotal'       => 10000,
        'total_amount'   => 10000,
        'amount_tendered'=> 10000,
        'change_amount'  => 0,
    ]);

    expect(collect(app(OnboardingService::class)->progress($this->tenant)['steps'])
        ->firstWhere('key', 'first_sale')['done'])->toBeTrue();
});

it('marks plan_upgraded as done when tenant has a paid plan', function () {
    expect(collect(app(OnboardingService::class)->progress($this->tenant)['steps'])
        ->firstWhere('key', 'plan_upgraded')['done'])->toBeFalse();

    $plan = Plan::create(['name' => 'Pro', 'code' => 'pro', 'price' => 99900, 'billing_period' => 'monthly']);
    $this->tenant->update(['plan_id' => $plan->id]);

    expect(collect(app(OnboardingService::class)->progress($this->tenant->fresh())['steps'])
        ->firstWhere('key', 'plan_upgraded')['done'])->toBeTrue();
});

it('computes correct percent', function () {
    $progress = app(OnboardingService::class)->progress($this->tenant);

    // Only store_created is done (1 out of 6 = 16%)
    expect($progress['completed'])->toBe(1)
        ->and($progress['total'])->toBe(6)
        ->and($progress['percent'])->toBe(16);
});

// ── OnboardingController::show ───────────────────────────────────────────────

it('renders onboarding page for admin', function () {
    $this->withoutVite();
    actingAs($this->admin)
        ->get('/onboarding')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('onboarding/Index')
            ->has('progress')
            ->has('progress.steps')
        );
});

it('redirects to login for unauthenticated user', function () {
    $this->get('/onboarding')->assertRedirect('/login');
});

// ── OnboardingController::dismiss ───────────────────────────────────────────

it('dismiss sets onboarding_dismissed_at on tenant', function () {
    expect($this->tenant->onboarding_dismissed_at)->toBeNull();

    actingAs($this->admin)
        ->post('/onboarding/dismiss')
        ->assertRedirect(route('dashboard'));

    expect($this->tenant->fresh()->onboarding_dismissed_at)->not->toBeNull();
});

it('dismiss is idempotent', function () {
    $this->tenant->update(['onboarding_dismissed_at' => now()->subHour()]);
    $first = $this->tenant->onboarding_dismissed_at;

    actingAs($this->admin)
        ->post('/onboarding/dismiss')
        ->assertRedirect(route('dashboard'));

    // timestamp should NOT change on a second call
    expect($this->tenant->fresh()->onboarding_dismissed_at->toDateTimeString())
        ->toBe($first->toDateTimeString());
});

// ── Dashboard prop ───────────────────────────────────────────────────────────

it('passes onboarding prop to dashboard for undismissed admin', function () {
    $this->withoutVite();
    actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('onboarding')
            ->where('onboarding.total', 6)
        );
});

it('passes null onboarding prop after dismiss', function () {
    $this->withoutVite();
    $this->tenant->update(['onboarding_dismissed_at' => now()]);

    actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('onboarding', null)
        );
});
