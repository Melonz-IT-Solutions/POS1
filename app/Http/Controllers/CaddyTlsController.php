<?php

namespace App\Http\Controllers;

use App\Models\TenantDomain;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Caddy on-demand TLS ask endpoint.
 *
 * Caddy calls GET /caddy/ask-tls?domain={domain} before issuing a certificate.
 * Return 200 → allow, 403 → deny.
 *
 * Caddyfile example:
 *   tls {
 *       on_demand
 *       get_certificate acme { ... }
 *   }
 *   on_demand_tls {
 *       ask https://app.pos1.ph/caddy/ask-tls
 *   }
 */
class CaddyTlsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $domain = (string) $request->query('domain', '');

        if (! $domain) {
            return response('missing domain', 400);
        }

        $allowed = TenantDomain::where('domain', $domain)
            ->whereNotNull('verified_at')
            ->exists();

        return $allowed
            ? response('', 200)
            : response('domain not allowed', 403);
    }
}
