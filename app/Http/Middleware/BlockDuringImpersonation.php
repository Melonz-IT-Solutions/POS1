<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Block sensitive state-changing actions while an impersonation session is active.
 *
 * We only block non-GET routes here (read-only browsing is fine).
 * Blocked patterns cover billing mutations and user deletion, ensuring a
 * super-admin cannot inadvertently change payment details or destroy accounts
 * while operating inside a tenant's context.
 */
class BlockDuringImpersonation
{
    /** Route name patterns that must not be reachable during impersonation. */
    private array $blocked = [
        'billing.checkout',
        'billing.cancel-subscription',
        'admin.users.destroy',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('impersonating')) {
            return $next($request);
        }

        // Allow GET / HEAD through — read-only is fine.
        if (in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $routeName = $request->route()?->getName() ?? '';

        foreach ($this->blocked as $pattern) {
            if (Str::is($pattern, $routeName)) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => 'This action is not permitted during an impersonation session.'], 403);
                }

                return back()->with('error', 'This action is not permitted during an impersonation session.');
            }
        }

        return $next($request);
    }
}
