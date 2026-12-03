<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Services\EntitlementService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function __construct(
        private readonly TenantContext      $tenantContext,
        private readonly EntitlementService $entitlements,
    ) {}

    public function show(): Response
    {
        $tenant = $this->tenantContext->currentOrFail();
        $tenant->load('plan');

        $productCount = Product::count();
        $userCount    = User::count();

        $productLimit = $this->entitlements->limitFor($tenant, 'products');
        $userLimit    = $this->entitlements->limitFor($tenant, 'users');

        return Inertia::render('settings/Account', [
            'tenant' => [
                'id'              => $tenant->id,
                'name'            => $tenant->name,
                'slug'            => $tenant->slug,
                'status'          => $tenant->status,
                'on_trial'        => $tenant->isOnTrial(),
                'trial_days_left' => $tenant->trialDaysLeft(),
                'plan'            => $tenant->plan ? [
                    'name'          => $tenant->plan->name,
                    'code'          => $tenant->plan->code,
                    'price_monthly' => $tenant->plan->price_monthly,
                ] : null,
            ],
            'usage' => [
                'products'      => $productCount,
                'product_limit' => $productLimit,
                'users'         => $userCount,
                'user_limit'    => $userLimit,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->currentOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $tenant->update(['name' => $data['name']]);

        return back()->with('success', 'Store name updated.');
    }
}
