<?php

use App\Jobs\SendShiftClosedReport;
use App\Mail\ShiftClosedReportMail;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeShiftTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "Shift Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $cashier = User::create([
        'name'              => "Cashier {$slug}",
        'email'             => "cashier-sh-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    $admin = User::create([
        'name'              => "Admin {$slug}",
        'email'             => "admin-sh-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $admin->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $admin->id]);

    Setting::set('shift_report_email_enabled', 'false', 'notifications');
    Setting::set('shift_report_email_address', '', 'notifications');

    return ['tenant' => $tenant, 'cashier' => $cashier, 'admin' => $admin];
}

function makeClosedShift(Tenant $tenant, User $cashier, array $overrides = []): Shift
{
    return Shift::create(array_merge([
        'tenant_id'      => $tenant->id,
        'cashier_id'     => $cashier->id,
        'status'         => 'closed',
        'opened_at'      => now()->subHours(8),
        'closed_at'      => now(),
        'opening_float'  => 50000,
        'closing_cash'   => 75000,
        'expected_cash'  => 70000,
        'over_short'     => 5000,
    ], $overrides));
}

// ── Job unit tests ────────────────────────────────────────────────────────────

it('job sends no mail when shift report email is disabled', function () {
    Mail::fake();

    ['tenant' => $tenant, 'cashier' => $cashier] = makeShiftTenant('disabled');

    $shift = makeClosedShift($tenant, $cashier);

    $job = new SendShiftClosedReport($shift, $tenant->id);
    $job->handle(app(TenantContext::class));

    Mail::assertNothingQueued();
});

it('job sends mail to owner when enabled and no custom address', function () {
    Mail::fake();

    ['tenant' => $tenant, 'cashier' => $cashier, 'admin' => $admin] = makeShiftTenant('owner');

    Setting::set('shift_report_email_enabled', 'true');

    $shift = makeClosedShift($tenant, $cashier);

    $job = new SendShiftClosedReport($shift, $tenant->id);
    $job->handle(app(TenantContext::class));

    Mail::assertQueued(ShiftClosedReportMail::class, fn ($m) =>
        $m->hasTo($admin->email)
    );
});

it('job sends mail to custom address when configured', function () {
    Mail::fake();

    ['tenant' => $tenant, 'cashier' => $cashier] = makeShiftTenant('custom');

    Setting::set('shift_report_email_enabled', 'true');
    Setting::set('shift_report_email_address', 'manager@store.com');

    $shift = makeClosedShift($tenant, $cashier);

    $job = new SendShiftClosedReport($shift, $tenant->id);
    $job->handle(app(TenantContext::class));

    Mail::assertQueued(ShiftClosedReportMail::class, fn ($m) =>
        $m->hasTo('manager@store.com')
    );
});

it('job skips when no recipient can be resolved', function () {
    Mail::fake();

    $tenant = Tenant::create(['name' => 'No Owner Shift', 'slug' => 'no-owner-sh', 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    Setting::set('shift_report_email_enabled', 'true');
    Setting::set('shift_report_email_address', '');

    $cashier = User::create([
        'name' => 'Cashier', 'email' => 'c-no-owner@test.com',
        'password' => bcrypt('p'), 'email_verified_at' => now(),
        'status' => 'active', 'tenant_id' => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    $shift = makeClosedShift($tenant, $cashier);

    $job = new SendShiftClosedReport($shift, $tenant->id);
    $job->handle(app(TenantContext::class));

    Mail::assertNothingQueued();
});

it('mail subject contains cashier name and tenant name', function () {
    Mail::fake();

    ['tenant' => $tenant, 'cashier' => $cashier] = makeShiftTenant('subject');

    Setting::set('shift_report_email_enabled', 'true');
    Setting::set('shift_report_email_address', 'boss@test.com');

    $shift = makeClosedShift($tenant, $cashier);

    $job = new SendShiftClosedReport($shift, $tenant->id);
    $job->handle(app(TenantContext::class));

    Mail::assertQueued(ShiftClosedReportMail::class, function ($m) use ($tenant, $cashier) {
        $subject = $m->envelope()->subject;
        return str_contains($subject, $tenant->name)
            && str_contains($subject, $cashier->name);
    });
});

it('stats contain correct totals', function () {
    Mail::fake();

    ['tenant' => $tenant, 'cashier' => $cashier] = makeShiftTenant('stats');

    Setting::set('shift_report_email_enabled', 'true');
    Setting::set('shift_report_email_address', 'boss@test.com');

    $shift = makeClosedShift($tenant, $cashier, [
        'opening_float' => 50000,
        'closing_cash'  => 75000,
        'expected_cash' => 70000,
        'over_short'    => 5000,
    ]);

    // Create a completed sale linked to this shift
    Sale::create([
        'tenant_id'      => $tenant->id,
        'cashier_id'     => $cashier->id,
        'shift_id'       => $shift->id,
        'receipt_number' => 'SH-001',
        'status'         => 'completed',
        'subtotal'       => 20000,
        'total_amount'   => 20000,
        'vat_amount'     => 0,
    ]);

    $job = new SendShiftClosedReport($shift, $tenant->id);
    $job->handle(app(TenantContext::class));

    Mail::assertQueued(ShiftClosedReportMail::class, function ($m) {
        return $m->stats['transaction_count'] === 1
            && $m->stats['total_sales'] === 20000
            && $m->stats['over_short'] === 5000;
    });
});

// ── Integration: ShiftController dispatches the job ───────────────────────────

it('closing a shift via API dispatches SendShiftClosedReport job', function () {
    Queue::fake();

    ['tenant' => $tenant, 'cashier' => $cashier] = makeShiftTenant('dispatch');

    // Open a shift first
    Shift::create([
        'tenant_id'     => $tenant->id,
        'cashier_id'    => $cashier->id,
        'status'        => 'open',
        'opened_at'     => now(),
        'opening_float' => 50000,
    ]);

    $this->actingAs($cashier)
        ->postJson(route('pos.shifts.close'), [
            'closing_cash' => 55000,
        ])
        ->assertOk();

    Queue::assertPushed(SendShiftClosedReport::class);
});
