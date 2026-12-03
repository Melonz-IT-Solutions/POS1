<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates stateless API requests via a Bearer token.
 *
 * Usage: add ->middleware('api.key') to any route that should
 * accept tenant API key authentication.
 *
 * On success: sets TenantContext so downstream code runs in the
 * correct tenant scope.
 *
 * Returns 401 for missing/invalid tokens and 403 for expired keys.
 */
class AuthenticateWithApiKey
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();

        if (! $bearer) {
            return response()->json(['error' => 'API key required.'], 401);
        }

        $apiKey = ApiKey::findByRawToken($bearer);

        if (! $apiKey) {
            return response()->json(['error' => 'Invalid API key.'], 401);
        }

        if ($apiKey->isExpired()) {
            return response()->json(['error' => 'API key has expired.'], 403);
        }

        // Stamp last used without firing model events
        $apiKey->updateQuietly(['last_used_at' => now()]);

        $this->tenantContext->set($apiKey->tenant);

        return $next($request);
    }
}
