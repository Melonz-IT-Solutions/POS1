<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards store routes against direct super-admin access.
 *
 * Super admins enter stores only via impersonation; they should never land
 * on /dashboard, /admin/*, /pos/*, or /billing/* directly. If one somehow
 * does (e.g. by typing the URL), redirect them to the platform panel.
 */
class RequireTenantUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_super_admin) {
            return redirect()->route('super-admin.dashboard');
        }

        return $next($request);
    }
}
