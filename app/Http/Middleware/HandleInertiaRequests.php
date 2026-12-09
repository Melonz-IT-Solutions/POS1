<?php

namespace App\Http\Middleware;

use App\Models\Announcement;
use App\Models\Setting;
use App\Models\Subscription;
use App\Services\EntitlementService;
use App\Services\TenantContext;
use App\Services\UsageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $flashToast = null;
        foreach (['success', 'error', 'warning', 'info'] as $type) {
            if ($message = $request->session()->get($type)) {
                $flashToast = ['type' => $type, 'message' => $message];
                break;
            }
        }

        $alerts = ['low_stock' => 0, 'draft_pos' => 0];
        if (($user = $request->user()) && ! $user->is_super_admin) {
            $alerts['low_stock'] = \App\Models\Product::active()
                ->where(function ($q) {
                    $q->lowStock()->orWhere('stock_quantity', 0);
                })
                ->count();

            if ($user->hasAnyRole(['Administrator', 'Manager'])) {
                $alerts['draft_pos'] = \App\Models\PurchaseOrder::where('status', 'draft')->count();
            }
        }

        $tenant   = app(TenantContext::class)->current();
        $features = $tenant
            ? app(EntitlementService::class)->featureFlags($tenant)
            : [];

        $subStatus = $tenant
            ? Subscription::allTenants()
                ->where('tenant_id', $tenant->id)
                ->latest()
                ->value('status')
            : null;

        return [
            ...parent::share($request),
            'name'    => config('app.name'),
            'app_env' => app()->environment(),
            'app_url' => config('app.url'),
            'auth' => [
                'user'           => $request->user(),
                'is_super_admin' => (bool) $request->user()?->is_super_admin,
            ],
            'tenant' => $tenant ? [
                'id'                       => $tenant->id,
                'name'                     => $tenant->name,
                'slug'                     => $tenant->slug,
                'status'                   => $tenant->status,
                'plan'                     => $tenant->plan?->code,
                'on_trial'                 => $tenant->isOnTrial(),
                'trial_days_left'          => $tenant->trialDaysLeft(),
                'subscription_status'      => $subStatus,
                'onboarding_dismissed'     => $tenant->onboardingDismissed(),
            ] : null,
            'features' => $features,
            'sidebarOpen'   => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'flash'         => ['toast' => $flashToast],
            'alerts'        => $alerts,
            'impersonating' => $request->session()->has('impersonating') ? [
                'original_name' => $request->session()->get('impersonating.original_name'),
                'tenant_name'   => $request->session()->get('impersonating.tenant_name'),
                'expires_at'    => $request->session()->get('impersonating.expires_at'),
            ] : null,
            'announcements' => $request->user()
                ? Announcement::active()->get(['id', 'title', 'body', 'type'])->toArray()
                : [],
            'usage_warnings' => $tenant && $request->user()
                ? app(UsageService::class)->warnings($tenant)
                : [],
            'receipt_logo_url' => $tenant && $request->user()
                ? (function () {
                    $path = Setting::get('receipt_logo_path');
                    return $path ? Storage::disk('public')->url($path) : null;
                })()
                : null,
            'void_requires_manager_pin' => $tenant && $request->user()
                ? (bool) Setting::get('void_requires_manager_pin', false)
                : false,
            'cashier_pin_lock' => $tenant && $request->user()
                ? [
                    'enabled' => (bool) Setting::get('cashier_pin_lock_enabled', false),
                    'timeout' => (int) (Setting::get('cashier_pin_lock_timeout', 5) ?: 5),
                ]
                : ['enabled' => false, 'timeout' => 5],
            'booking_provider'   => config('services.booking.provider', 'email'),
            'calendly_event_url' => config('services.calendly.event_url'),
        ];
    }
}
