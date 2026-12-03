<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the current tenant and stores it in TenantContext.
 *
 * Resolution order:
 *   1. Host header  — subdomain ({slug}.{TENANT_DOMAIN}) or verified custom domain.
 *   2. Authenticated user's tenant (fallback for local dev or single-domain setup).
 *
 * Security guarantee: if the host resolves to tenant A but the authenticated
 * user belongs to tenant B, the request is rejected with 403.
 */
class ResolveTenant
{
    public function __construct(private readonly TenantContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        // Platform admin panel (admin.pos1.ph) — no tenant context needed.
        // Also reserves the 'admin' slug so no store can claim admin.pos1.ph.
        $baseDomain = config('tenancy.domain', 'pos1.ph');
        $host       = $request->getHost();

        if ($host === 'admin.' . $baseDomain) {
            return $next($request);
        }

        // Detect whether the request arrived on a platform subdomain.
        // e.g. store1.pos1.ph → true; pos1.ph or myshop.com → false.
        $isPlatformSubdomain = str_ends_with($host, '.' . $baseDomain)
            && $host !== $baseDomain;

        $hostTenant = $this->resolveFromHost($host);
        $user       = $request->user();

        if ($hostTenant !== null && $user !== null) {
            // Strict isolation: user must belong to the host's tenant.
            if ((int) $user->tenant_id !== (int) $hostTenant->id) {
                abort(403, 'You do not have access to this tenant.');
            }
        }

        // If the request came in on a platform subdomain but no qualifying
        // tenant was found (slug missing, tenant inactive, or plan too low),
        // redirect to the branded "not found" page. Never fall back to the
        // logged-in user's tenant — that would let any invented subdomain
        // silently resolve.
        if ($isPlatformSubdomain && $hostTenant === null) {
            // Allow the not-found page itself through to prevent a redirect loop.
            if ($request->is('subdomain-not-found')) {
                return $next($request);
            }

            return redirect()->route('subdomain.not-found');
        }

        $tenant = $hostTenant ?? ($user?->tenant ?? null);

        if ($tenant !== null) {
            $this->context->set($tenant);
        }

        return $next($request);
    }

    private function resolveFromHost(string $host): ?Tenant
    {
        $baseDomain = config('tenancy.domain', 'pos1.ph');

        // Subdomain: {slug}.pos1.ph
        if (str_ends_with($host, '.' . $baseDomain)) {
            $slug = substr($host, 0, \strlen($host) - \strlen('.' . $baseDomain));

            // Reject nested subdomains like "a.b.pos1.ph"
            if ($slug && ! str_contains($slug, '.')) {
                $tenant = Tenant::query()
                    ->where('slug', $slug)
                    ->where('status', 'active')
                    ->with('plan.features')
                    ->first();

                // Subdomain access requires the Pro MAX plan (custom_domain feature).
                // Tenants with no plan or a lower-tier plan are not reachable via subdomain.
                if ($tenant === null || $tenant->plan_id === null || ! $tenant->can('custom_domain')) {
                    return null;
                }

                return $tenant;
            }
        }

        // Verified custom domain
        return TenantDomain::query()
            ->where('domain', $host)
            ->whereNotNull('verified_at')
            ->with('tenant')
            ->first()
            ?->tenant;
    }
}
