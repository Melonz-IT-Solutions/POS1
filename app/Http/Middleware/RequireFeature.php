<?php

namespace App\Http\Middleware;

use App\Services\EntitlementService;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireFeature
{
    public function __construct(
        private readonly TenantContext      $tenantContext,
        private readonly EntitlementService $entitlements,
    ) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $tenant = $this->tenantContext->current();

        // No tenant context (e.g. artisan) → let it through.
        if ($tenant === null) {
            return $next($request);
        }

        if (! $this->entitlements->can($tenant, $feature)) {
            if ($request->wantsJson() || $request->header('X-Inertia')) {
                abort(402, "Your plan does not include the \"{$feature}\" feature.");
            }

            return redirect()->route('dashboard')
                ->with('error', 'This feature is not available on your current plan. Please upgrade to access it.');
        }

        return $next($request);
    }
}
