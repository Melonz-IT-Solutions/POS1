# SSL Setup for POS1 SaaS

This document covers SSL certificate provisioning for two scenarios:
1. **Wildcard cert** — `*.pos1.ph` subdomains (all tenants on the platform subdomain)
2. **On-demand SSL** — custom domains added by tenants (e.g. `pos.mystore.com`)

---

## 1. Wildcard Certificate (`*.pos1.ph`)

A single wildcard certificate covers every tenant subdomain without additional work per tenant.

### Option A — Caddy (Recommended)

```caddy
# /etc/caddy/Caddyfile
*.pos1.ph {
    tls {
        dns cloudflare {env.CLOUDFLARE_API_TOKEN}
    }
    reverse_proxy 127.0.0.1:8000
}
```

Caddy uses ACME DNS-01 challenge via your DNS provider (Cloudflare, Route 53, etc.) to issue the wildcard cert automatically. No manual renewal needed.

Required: `CLOUDFLARE_API_TOKEN` (or equivalent) in Caddy's environment.

### Option B — Certbot + nginx

```bash
certbot certonly \
  --dns-cloudflare \
  --dns-cloudflare-credentials /etc/letsencrypt/cloudflare.ini \
  -d "*.pos1.ph" -d "pos1.ph"
```

Add cron for auto-renewal:
```bash
0 0 * * * certbot renew --quiet && systemctl reload nginx
```

---

## 2. On-Demand SSL for Custom Domains

Custom domains (e.g. `pos.mystore.com`) require per-domain certificates issued
after:
1. Tenant adds the domain via the POS1 admin panel.
2. Tenant verifies ownership via DNS TXT record (`_pos1-verify.<domain> TXT pos1-verify=<token>`).
3. Tenant points their domain's `CNAME` record to `app.pos1.ph`.
4. Certificate is issued on first HTTPS request (on-demand TLS).

### Option A — Caddy On-Demand TLS (Recommended)

Caddy supports issuing certs automatically for any hostname on the first request,
with an optional ask endpoint to gate which domains are allowed.

```caddy
# Global options
{
    on_demand_tls {
        ask https://app.pos1.ph/caddy/ask-tls
        interval 2m
        burst 5
    }
}

# Catch-all for custom domains
http://, https:// {
    tls {
        on_demand
    }
    reverse_proxy 127.0.0.1:8000
}
```

**Ask endpoint** (Laravel route — add to `routes/web.php`):

```php
// Called by Caddy before issuing a cert.
// Return 200 if the domain is a verified tenant domain, 403 otherwise.
Route::get('/caddy/ask-tls', function (Request $request) {
    $domain = $request->query('domain');
    $exists = \App\Models\TenantDomain::query()
        ->where('domain', $domain)
        ->whereNotNull('verified_at')
        ->exists();
    abort_unless($exists, 403);
    return response('ok');
})->name('caddy.ask-tls');
```

### Option B — Cloudflare for SaaS

Cloudflare for SaaS allows tenants to point their CNAME to your Cloudflare
zone, and Cloudflare issues certs automatically.

1. Enable "Cloudflare for SaaS" on your zone.
2. When a tenant verifies their domain, call the Cloudflare API to create
   a Custom Hostname:

```php
Http::withToken(config('services.cloudflare.api_token'))
    ->post("https://api.cloudflare.com/client/v4/zones/{$zoneId}/custom_hostnames", [
        'hostname' => $domain,
        'ssl'      => ['method' => 'http', 'type' => 'dv'],
    ]);
```

3. Poll the Custom Hostname status and update `tenant_domains.ssl_status` accordingly.

### Option C — Manual Let's Encrypt + nginx

```bash
certbot certonly --nginx -d pos.mystore.com
```

Then add an nginx server block for the domain. Not recommended for SaaS at scale.

---

## SSL Status Lifecycle

The `tenant_domains.ssl_status` column tracks certificate state:

| Value     | Meaning |
|-----------|---------|
| `none`    | Subdomain or not yet verified |
| `pending` | Domain verified; CNAME not yet pointed or cert not yet issued |
| `active`  | Certificate is live |
| `failed`  | Certificate issuance failed (domain unreachable, DNS misconfigured) |

Update `ssl_status` from your provisioner webhook or polling job:
```php
$domain = TenantDomain::where('domain', $host)->firstOrFail();
app(DomainVerificationService::class)->markSslActive($domain);
```

---

## ResolveTenant Middleware

The `ResolveTenant` middleware already handles both subdomains and verified custom domains.
No additional configuration needed once a domain is verified and the CNAME is live.

---

## Checklist for Production

- [ ] Wildcard cert for `*.pos1.ph` configured and auto-renewing
- [ ] On-demand TLS configured (Caddy ask endpoint or Cloudflare for SaaS)
- [ ] `PAYMONGO_SECRET_KEY`, `PAYMONGO_PUBLIC_KEY`, `PAYMONGO_WEBHOOK_SECRET` set
- [ ] `TENANT_DOMAIN=pos1.ph` in `.env`
- [ ] Caddy/nginx configured to forward `Host` header to PHP-FPM
- [ ] Webhook registered in PayMongo dashboard pointing to `https://app.pos1.ph/webhooks/paymongo`
