<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;

/**
 * Computes a tenant's onboarding checklist state.
 *
 * All queries run in the current TenantContext (scoped automatically).
 * Steps are always computed live — no extra DB tracking columns.
 */
class OnboardingService
{
    /**
     * Returns an array of step arrays, each with:
     *  key   string   — machine-readable identifier
     *  label string   — human-readable title
     *  hint  string   — brief description
     *  done  bool     — completion state
     *  href  string   — route URL for the action (null if done or N/A)
     */
    public function steps(Tenant $tenant): array
    {
        $hasSale    = Sale::exists();
        $planCode   = $tenant->plan?->code ?? 'free';
        $isPaid     = $planCode !== 'free' && ! $tenant->isOnTrial();

        return [
            [
                'key'   => 'store_created',
                'label' => 'Create your store',
                'hint'  => 'Your store has been set up successfully.',
                'done'  => true,
                'href'  => null,
            ],
            [
                'key'   => 'product_added',
                'label' => 'Add your first product',
                'hint'  => 'Add at least one product to your catalog.',
                'done'  => Product::exists(),
                'href'  => route('admin.products.create'),
            ],
            [
                'key'   => 'receipt_configured',
                'label' => 'Configure receipt settings',
                'hint'  => 'Set your store name, address, and receipt prefix.',
                'done'  => Setting::where('key', 'store_name')->exists(),
                'href'  => route('admin.settings.index'),
            ],
            [
                'key'   => 'cashier_invited',
                'label' => 'Invite a cashier',
                'hint'  => 'Create a user account for your first cashier.',
                'done'  => User::where('id', '!=', $tenant->owner_user_id)->exists(),
                'href'  => route('admin.users.create'),
            ],
            [
                'key'   => 'first_sale',
                'label' => 'Make your first sale',
                'hint'  => 'Open the POS terminal and complete a transaction.',
                'done'  => $hasSale,
                'href'  => route('pos.index'),
            ],
            [
                'key'   => 'plan_upgraded',
                'label' => 'Upgrade to a paid plan',
                'hint'  => 'Subscribe to keep your Pro features after the trial.',
                'done'  => $isPaid,
                'href'  => route('billing.index'),
            ],
        ];
    }

    /**
     * Number of steps completed out of total.
     */
    public function progress(Tenant $tenant): array
    {
        $steps     = $this->steps($tenant);
        $completed = count(array_filter($steps, fn ($s) => $s['done']));
        $total     = count($steps);

        return [
            'steps'     => $steps,
            'completed' => $completed,
            'total'     => $total,
            'percent'   => $total > 0 ? intval($completed / $total * 100) : 0,
            'all_done'  => $completed === $total,
        ];
    }
}
