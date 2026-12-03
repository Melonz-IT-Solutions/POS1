<?php

namespace App\Services;

use App\Contracts\DnsResolverInterface;
use App\Models\TenantDomain;
use Illuminate\Support\Str;

class DomainVerificationService
{
    /**
     * DNS TXT record name prefix. Full record: `_pos1-verify.{domain}`.
     */
    private const TXT_RECORD_HOST_PREFIX = '_pos1-verify.';

    /**
     * DNS TXT record value prefix. Full value: `pos1-verify={token}`.
     */
    private const TXT_VALUE_PREFIX = 'pos1-verify=';

    public function __construct(
        private readonly DnsResolverInterface $dns,
    ) {}

    // ── Token management ─────────────────────────────────────────────────────

    /**
     * Returns the existing verification token, or generates and persists a new one.
     */
    public function ensureToken(TenantDomain $domain): string
    {
        if ($domain->verification_token) {
            return $domain->verification_token;
        }

        $token = Str::random(48);
        $domain->update(['verification_token' => $token]);

        return $token;
    }

    // ── DNS TXT record details ────────────────────────────────────────────────

    /**
     * The hostname the tenant must add the TXT record to.
     * e.g. `_pos1-verify.pos.mystore.com`
     */
    public function txtRecordHost(TenantDomain $domain): string
    {
        return self::TXT_RECORD_HOST_PREFIX . $domain->domain;
    }

    /**
     * The value the TXT record must contain.
     * e.g. `pos1-verify=abc123`
     */
    public function txtRecordValue(TenantDomain $domain): string
    {
        return self::TXT_VALUE_PREFIX . $this->ensureToken($domain);
    }

    // ── Verification ─────────────────────────────────────────────────────────

    /**
     * Queries DNS and returns whether the domain is now verified.
     * Marks `verified_at` on success; updates `verification_checked_at` always.
     */
    public function verify(TenantDomain $domain): bool
    {
        $token         = $this->ensureToken($domain);
        $expectedValue = self::TXT_VALUE_PREFIX . $token;
        $lookupHost    = self::TXT_RECORD_HOST_PREFIX . $domain->domain;

        $records = $this->dns->getTxtRecords($lookupHost);

        $found = false;
        foreach ($records as $record) {
            $txt = trim($record['txt'] ?? $record['entries'][0] ?? '');
            if ($txt === $expectedValue) {
                $found = true;
                break;
            }
        }

        $update = ['verification_checked_at' => now()];

        if ($found) {
            $update['verified_at'] = now();
        }

        $domain->update($update);
        $domain->refresh();

        return $found;
    }

    // ── SSL status helpers ────────────────────────────────────────────────────

    /**
     * Mark the domain's SSL certificate as active (called by an external
     * provisioner such as Caddy's on-demand TLS or a Let's Encrypt webhook).
     */
    public function markSslActive(TenantDomain $domain): void
    {
        $domain->update(['ssl_status' => 'active']);
    }

    public function markSslFailed(TenantDomain $domain): void
    {
        $domain->update(['ssl_status' => 'failed']);
    }

    public function markSslPending(TenantDomain $domain): void
    {
        $domain->update(['ssl_status' => 'pending']);
    }
}
