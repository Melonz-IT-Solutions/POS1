<?php

namespace App\Http\Middleware;

use App\Services\EntitlementService;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards resource-create routes against plan limits.
 *
 * Usage: middleware('limit:products') or middleware('limit:users')
 *
 * Returns 402 (JSON/Inertia) or redirects back with an error (browser).
 */
class CheckWithinLimit
{
    public function __construct(
        private readonly TenantContext      $tenantContext,
        private readonly EntitlementService $entitlements,
    ) {}

    public function handle(Request $request, Closure $next, string $metric): Response
    {
        $tenant = $this->tenantContext->current();

        // No tenant context (artisan, super-admin) → let through.
        if ($tenant === null) {
            return $next($request);
        }

        if (! $this->entitlements->withinLimit($tenant, $metric)) {
            $limit = $this->entitlements->limitFor($tenant, $metric);
            $message = "You have reached your plan limit of {$limit} {$metric}. "
                . 'Please upgrade your plan to add more.';

            if ($request->wantsJson() || $request->header('X-Inertia')) {
                abort(402, $message);
            }

            return redirect()->back()->with('error', $message);
        }

        return $next($request);
    }
}
