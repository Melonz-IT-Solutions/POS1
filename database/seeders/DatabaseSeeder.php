<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // Plans must seed before TenantSeeder so the default tenant can
            // be assigned a plan_id.
            PlanSeeder::class,
            // Tenant must be before all business seeders — sets TenantContext.
            TenantSeeder::class,
            RolesAndPermissionsSeeder::class,
            SettingSeeder::class,
            AdminUserSeeder::class,
            PaymentMethodSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            CustomerSeeder::class,
            DemoProductSeeder::class,
        ]);
    }
}
