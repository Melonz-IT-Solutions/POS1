<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Feature;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    public function index(): Response
    {
        $plans = Plan::with(['features', 'tenants'])
            ->withCount('tenants')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Plan $p) => [
                'id'            => $p->id,
                'code'          => $p->code,
                'name'          => $p->name,
                'price_monthly' => $p->price_monthly,
                'price_yearly'  => $p->price_yearly,
                'max_products'  => $p->max_products,
                'max_users'     => $p->max_users,
                'is_active'     => $p->is_active,
                'sort_order'    => $p->sort_order,
                'tenant_count'  => $p->tenants_count,
                'feature_count' => $p->features->count(),
            ]);

        return Inertia::render('super-admin/Plans', [
            'plans'        => $plans,
            'total_features' => Feature::count(),
        ]);
    }

    public function edit(Plan $plan): Response
    {
        $plan->load('features');
        $features = Feature::orderBy('key')->get(['id', 'key', 'name']);

        return Inertia::render('super-admin/PlanEdit', [
            'plan'     => [
                'id'            => $plan->id,
                'code'          => $plan->code,
                'name'          => $plan->name,
                'price_monthly' => $plan->price_monthly,
                'price_yearly'  => $plan->price_yearly,
                'max_products'  => $plan->max_products,
                'max_users'     => $plan->max_users,
                'is_active'     => $plan->is_active,
                'sort_order'    => $plan->sort_order,
                'feature_ids'   => $plan->features->pluck('id')->all(),
            ],
            'features' => $features,
        ]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:60'],
            'price_monthly' => ['required', 'integer', 'min:0'],
            'price_yearly'  => ['required', 'integer', 'min:0'],
            'max_products'  => ['nullable', 'integer', 'min:1'],
            'max_users'     => ['nullable', 'integer', 'min:1'],
            'is_active'     => ['boolean'],
            'sort_order'    => ['required', 'integer', 'min:0'],
            'feature_ids'   => ['array'],
            'feature_ids.*' => ['integer', 'exists:features,id'],
        ]);

        $featureIds = $data['feature_ids'] ?? [];
        unset($data['feature_ids']);

        $plan->update($data);
        $plan->features()->sync($featureIds);

        return redirect()->route('super-admin.plans.index')
            ->with('success', "Plan \"{$plan->name}\" updated.");
    }

    public function toggle(Plan $plan): RedirectResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);
        $state = $plan->is_active ? 'activated' : 'deactivated';

        return redirect()->route('super-admin.plans.index')
            ->with('success', "Plan \"{$plan->name}\" {$state}.");
    }
}
