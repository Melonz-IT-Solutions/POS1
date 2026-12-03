<?php

use App\Models\CashierGoal;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeGoalTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "Goal Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $admin = User::create([
        'name'              => "Admin {$slug}",
        'email'             => "admin-goal-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $admin->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $admin->id]);

    $cashier = User::create([
        'name'              => "Cashier {$slug}",
        'email'             => "cashier-goal-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    return ['tenant' => $tenant, 'admin' => $admin, 'cashier' => $cashier];
}

it('admin can set a cashier goal', function () {
    ['admin' => $admin, 'cashier' => $cashier] = makeGoalTenant('set');

    $this->actingAs($admin)
        ->postJson(route('admin.cashier-goals.upsert'), [
            'cashier_id'    => $cashier->id,
            'period'        => '2026-11',
            'target_amount' => 1000000,
        ])
        ->assertOk()
        ->assertJsonPath('goal.target_amount', 1000000);

    expect(CashierGoal::count())->toBe(1);
});

it('upsert updates existing goal', function () {
    ['admin' => $admin, 'cashier' => $cashier] = makeGoalTenant('update-goal');

    $this->actingAs($admin)
        ->postJson(route('admin.cashier-goals.upsert'), [
            'cashier_id'    => $cashier->id,
            'period'        => '2026-11',
            'target_amount' => 1000000,
        ]);

    $this->actingAs($admin)
        ->postJson(route('admin.cashier-goals.upsert'), [
            'cashier_id'    => $cashier->id,
            'period'        => '2026-11',
            'target_amount' => 2000000,
        ])
        ->assertOk()
        ->assertJsonPath('goal.target_amount', 2000000);

    expect(CashierGoal::count())->toBe(1);
});

it('cashier cannot set goals', function () {
    ['cashier' => $cashier] = makeGoalTenant('cashier-goal');

    $this->actingAs($cashier)
        ->postJson(route('admin.cashier-goals.upsert'), [
            'cashier_id'    => $cashier->id,
            'period'        => '2026-11',
            'target_amount' => 1000000,
        ])
        ->assertStatus(403);
});

it('period must be YYYY-MM format', function () {
    ['admin' => $admin, 'cashier' => $cashier] = makeGoalTenant('period-format');

    $this->actingAs($admin)
        ->postJson(route('admin.cashier-goals.upsert'), [
            'cashier_id'    => $cashier->id,
            'period'        => '2026/11',
            'target_amount' => 1000000,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('period');
});

it('goal index page shows cashiers and goals', function () {
    ['admin' => $admin, 'cashier' => $cashier] = makeGoalTenant('index');

    CashierGoal::create([
        'cashier_id'    => $cashier->id,
        'period'        => now()->format('Y-m'),
        'target_amount' => 500000,
    ]);

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('admin.cashier-goals.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reports/CashierGoals')
            ->has('rows')
        );
});
