<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // TenantSeeder must run before this seeder.
        // TenantContext should already be set; if not (e.g. running this seeder in isolation),
        // fall back to the default tenant.
        if (app(TenantContext::class)->current() === null) {
            $tenant = Tenant::where('slug', 'default')->firstOrFail();
            app(TenantContext::class)->set($tenant);
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@pos.com'],
            [
                'name'              => 'Administrator',
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
                'status'            => 'active',
            ]
        );
        $admin->assignRole('Administrator');

        // Mark this user as the tenant owner if none set yet.
        $tenant = app(TenantContext::class)->current();
        if ($tenant && $tenant->owner_user_id === null) {
            $tenant->update(['owner_user_id' => $admin->id]);
        }

        $manager = User::firstOrCreate(
            ['email' => 'manager@pos.com'],
            [
                'name'              => 'Store Manager',
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
                'status'            => 'active',
            ]
        );
        $manager->assignRole('Manager');

        $cashier = User::firstOrCreate(
            ['email' => 'cashier@pos.com'],
            [
                'name'              => 'Cashier One',
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
                'status'            => 'active',
            ]
        );
        $cashier->assignRole('Cashier');

        // Super-admin — platform-wide administrator. Not tenant-scoped.
        // We temporarily clear TenantContext so the user gets no tenant_id.
        $context  = app(\App\Services\TenantContext::class);
        $previous = $context->current();
        $context->clear();

        $superAdmin = User::allTenants()->firstOrCreate(
            ['email' => 'superadmin@pos.com'],
            [
                'name'              => 'Super Admin',
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
                'status'            => 'active',
                'is_super_admin'    => true,
                'platform_role'     => 'owner',
            ]
        );
        $superAdmin->update(['is_super_admin' => true, 'platform_role' => 'owner']);
        $superAdmin->assignRole('Administrator');

        // Restore tenant context.
        if ($previous) {
            $context->set($previous);
        }
    }
}
