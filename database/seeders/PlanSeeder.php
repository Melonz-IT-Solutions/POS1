<?php

namespace Database\Seeders;

use App\Models\Feature;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    // All 17 feature keys in the system.
    private const FEATURES = [
        'inventory'           => 'Inventory Tracking',
        'suppliers_po'        => 'Suppliers & Purchase Orders',
        'loyalty'             => 'Loyalty Points',
        'full_reports'        => 'Full Reports Suite',
        'shifts_zreading'     => 'Shift Management & Z-Reading',
        'bir_export'          => 'BIR Export (SLS)',
        'csv_import'          => 'CSV Import (Products & Customers)',
        'email_receipts'      => 'Email Receipts',
        'gift_cards'          => 'Gift Cards',
        'layaway'             => 'Layaway / Deposits',
        'bundles'             => 'Product Bundles',
        'bulk_pricing'        => 'Bulk Price Update',
        'inventory_valuation' => 'Inventory Valuation Report',
        'expenses'            => 'Expense Tracking',
        'approvals_audit'     => 'Approvals & Audit Log',
        'custom_domain'       => 'Custom Domain',
        'priority_support'    => 'Priority Support',
    ];

    private function plans(): array
    {
        return [
            [
                'code'          => 'free',
                'name'          => 'Free',
                'price_monthly' => 0,
                'price_yearly'  => 0,
                'max_products'  => 5,
                'max_users'     => 1,
                'is_active'     => true,
                'sort_order'    => 1,
                'features'      => [],
            ],
            [
                'code'          => 'pro',
                'name'          => 'Pro',
                'price_monthly' => 94900,   // ₱949/mo
                'price_yearly'  => 949000,  // ₱9,490/yr (2 months free)
                'max_products'  => 1000,
                'max_users'     => 3,
                'is_active'     => true,
                'sort_order'    => 2,
                'features'      => [
                    'inventory', 'suppliers_po', 'loyalty', 'full_reports',
                    'shifts_zreading', 'bir_export', 'csv_import', 'email_receipts',
                ],
            ],
            [
                'code'          => 'pro_max',
                'name'          => 'Pro Max',
                'price_monthly' => 144900,  // ₱1,449/mo
                'price_yearly'  => 1449000, // ₱14,490/yr (2 months free)
                'max_products'  => null,    // unlimited
                'max_users'     => null,    // unlimited
                'is_active'     => true,
                'sort_order'    => 3,
                'features'      => array_keys(self::FEATURES), // all 17
            ],
        ];
    }

    public function run(): void
    {
        // Upsert features.
        foreach (self::FEATURES as $key => $name) {
            Feature::firstOrCreate(['key' => $key], ['name' => $name]);
        }

        // Upsert plans + sync features.
        foreach ($this->plans() as $planData) {
            $featureKeys = $planData['features'];
            unset($planData['features']);

            $plan = Plan::firstOrCreate(['code' => $planData['code']], $planData);

            // Keep plan attributes in sync on re-runs.
            $plan->fill($planData)->save();

            $featureIds = Feature::whereIn('key', $featureKeys)->pluck('id');
            $plan->features()->sync($featureIds);
        }
    }
}
