<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks all web requests when the tenant's status is 'suspended'.
 *
 * Super-admin impersonation bypasses the block so admins can inspect the
 * tenant while suspended.
 */
class EnforceTenantStatus
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->context->current();

        if ($tenant === null || $tenant->status !== 'suspended') {
            return $next($request);
        }

        // Allow super-admin impersonation sessions to pass through.
        if ($request->session()->has('impersonating')) {
            return $next($request);
        }

        // Allow JSON / API requests to get a machine-readable error.
        if ($request->wantsJson()) {
            abort(503, 'Your account has been suspended. Please contact support.');
        }

        return Inertia::render('errors/Suspended', [
            'tenant_name' => $tenant->name,
        ])->toResponse($request)->setStatusCode(503);
    }
}
