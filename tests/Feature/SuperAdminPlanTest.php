<?php

use App\Models\Feature;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeSuperAdminForPlanTests(): User
{
    $user = User::allTenants()->create([
        'name'              => 'Super Admin',
        'email'             => 'superadmin-plan@test.com',
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'is_super_admin'    => true,
    ]);
    $user->assignRole('Administrator');
    return $user;
}

function makeTestPlan(string $code = 'test-plan'): Plan
{
    return Plan::create([
        'code'          => $code,
        'name'          => 'Test Plan',
        'price_monthly' => 99900,
        'price_yearly'  => 999900,
        'max_products'  => 100,
        'max_users'     => 5,
        'is_active'     => true,
        'sort_order'    => 10,
    ]);
}

function makeTestFeature(string $key): Feature
{
    return Feature::firstOrCreate(['key' => $key], ['name' => ucfirst($key)]);
}

// ── Authorization ─────────────────────────────────────────────────────────────

it('blocks non-super-admin from plans index', function () {
    $plan = makeTestPlan('block-plan');

    $regularUser = User::allTenants()->create([
        'name'              => 'Regular',
        'email'             => 'regular@test.com',
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
    ]);
    $regularUser->assignRole('Administrator');

    $this->actingAs($regularUser)
        ->get(route('super-admin.plans.index'))
        ->assertForbidden();
});

// ── Plans index ───────────────────────────────────────────────────────────────

it('lists all plans for super-admin', function () {
    $superAdmin = makeSuperAdminForPlanTests();
    makeTestPlan('list-plan-a');
    makeTestPlan('list-plan-b');

    $this->withoutVite();
    $this->actingAs($superAdmin)
        ->get(route('super-admin.plans.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('super-admin/Plans')
            ->has('plans')
        );
});

it('includes feature and tenant counts on the plans list', function () {
    $superAdmin = makeSuperAdminForPlanTests();
    $plan       = makeTestPlan('count-plan');
    $f1         = makeTestFeature('inventory');
    $f2         = makeTestFeature('loyalty');
    $plan->features()->sync([$f1->id, $f2->id]);

    $this->withoutVite();
    $this->actingAs($superAdmin)
        ->get(route('super-admin.plans.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('plans', fn ($p) => $p
                ->first(fn ($row) => $row
                    ->where('code', 'count-plan')
                    ->where('feature_count', 2)
                    ->etc()
                )
            )
        );
});

// ── Edit page ─────────────────────────────────────────────────────────────────

it('renders the edit page with plan data and all features', function () {
    $superAdmin = makeSuperAdminForPlanTests();
    $plan       = makeTestPlan('edit-view-plan');
    makeTestFeature('inventory');
    makeTestFeature('loyalty');

    $this->withoutVite();
    $this->actingAs($superAdmin)
        ->get(route('super-admin.plans.edit', $plan))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('super-admin/PlanEdit')
            ->where('plan.id', $plan->id)
            ->has('features')
        );
});

// ── Update ────────────────────────────────────────────────────────────────────

it('updates plan details', function () {
    $superAdmin = makeSuperAdminForPlanTests();
    $plan       = makeTestPlan('update-plan');

    $this->actingAs($superAdmin)
        ->put(route('super-admin.plans.update', $plan), [
            'name'          => 'Updated Plan',
            'price_monthly' => 149900,
            'price_yearly'  => 1499900,
            'max_products'  => 200,
            'max_users'     => 8,
            'is_active'     => true,
            'sort_order'    => 5,
            'feature_ids'   => [],
        ])
        ->assertRedirect(route('super-admin.plans.index'))
        ->assertSessionHas('success');

    expect($plan->fresh())
        ->name->toBe('Updated Plan')
        ->price_monthly->toBe(149900)
        ->max_products->toBe(200);
});

it('syncs features when updating a plan', function () {
    $superAdmin = makeSuperAdminForPlanTests();
    $plan       = makeTestPlan('feature-sync-plan');
    $f1         = makeTestFeature('inventory-sync');
    $f2         = makeTestFeature('loyalty-sync');
    $f3         = makeTestFeature('bir_export-sync');

    // Start with f1 only
    $plan->features()->sync([$f1->id]);

    // Update to f2 + f3
    $this->actingAs($superAdmin)
        ->put(route('super-admin.plans.update', $plan), [
            'name'          => $plan->name,
            'price_monthly' => $plan->price_monthly,
            'price_yearly'  => $plan->price_yearly,
            'max_products'  => $plan->max_products,
            'max_users'     => $plan->max_users,
            'is_active'     => true,
            'sort_order'    => $plan->sort_order,
            'feature_ids'   => [$f2->id, $f3->id],
        ])
        ->assertRedirect(route('super-admin.plans.index'));

    $plan->load('features');
    expect($plan->features->pluck('id')->sort()->values()->all())
        ->toBe(collect([$f2->id, $f3->id])->sort()->values()->all());
});

it('allows setting max_products and max_users to null (unlimited)', function () {
    $superAdmin = makeSuperAdminForPlanTests();
    $plan       = makeTestPlan('unlimited-update-plan');

    $this->actingAs($superAdmin)
        ->put(route('super-admin.plans.update', $plan), [
            'name'          => $plan->name,
            'price_monthly' => $plan->price_monthly,
            'price_yearly'  => $plan->price_yearly,
            'max_products'  => null,
            'max_users'     => null,
            'is_active'     => true,
            'sort_order'    => $plan->sort_order,
            'feature_ids'   => [],
        ])
        ->assertRedirect();

    expect($plan->fresh())
        ->max_products->toBeNull()
        ->max_users->toBeNull();
});

// ── Toggle ────────────────────────────────────────────────────────────────────

it('deactivates an active plan', function () {
    $superAdmin = makeSuperAdminForPlanTests();
    $plan       = makeTestPlan('toggle-off-plan');

    $this->actingAs($superAdmin)
        ->post(route('super-admin.plans.toggle', $plan))
        ->assertRedirect(route('super-admin.plans.index'))
        ->assertSessionHas('success');

    expect($plan->fresh()->is_active)->toBeFalse();
});

it('activates an inactive plan', function () {
    $superAdmin = makeSuperAdminForPlanTests();
    $plan       = makeTestPlan('toggle-on-plan');
    $plan->update(['is_active' => false]);

    $this->actingAs($superAdmin)
        ->post(route('super-admin.plans.toggle', $plan))
        ->assertRedirect(route('super-admin.plans.index'))
        ->assertSessionHas('success');

    expect($plan->fresh()->is_active)->toBeTrue();
});
