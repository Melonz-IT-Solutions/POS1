<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TenantDomain;
use App\Services\DomainVerificationService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DomainController extends Controller
{
    public function __construct(
        private readonly TenantContext            $tenantContext,
        private readonly DomainVerificationService $verification,
    ) {}

    public function index(): Response
    {
        $tenant  = $this->tenantContext->currentOrFail();
        $domains = TenantDomain::where('tenant_id', $tenant->id)
            ->orderByDesc('is_primary')
            ->orderBy('type')
            ->get()
            ->map(fn (TenantDomain $d) => [
                'id'                       => $d->id,
                'domain'                   => $d->domain,
                'type'                     => $d->type,
                'is_primary'               => $d->is_primary,
                'is_verified'              => $d->isVerified(),
                'verified_at'              => $d->verified_at?->toDateTimeString(),
                'ssl_status'               => $d->ssl_status,
                'verification_checked_at'  => $d->verification_checked_at?->toDateTimeString(),
                // Only reveal instructions for unverified custom domains.
                'txt_record_host'          => $d->type === 'custom' && ! $d->isVerified()
                    ? $this->verification->txtRecordHost($d)
                    : null,
                'txt_record_value'         => $d->type === 'custom' && ! $d->isVerified()
                    ? $this->verification->txtRecordValue($d)
                    : null,
            ]);

        return Inertia::render('domains/Index', [
            'domains'    => $domains,
            'base_domain'=> config('tenancy.domain', 'pos1.ph'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->currentOrFail();

        $request->validate([
            'domain' => [
                'required',
                'string',
                'max:253',
                'regex:/^([a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,}$/',
                'unique:tenant_domains,domain',
            ],
        ]);

        $domain = strtolower(trim($request->input('domain')));

        // Reject subdomains of the platform's own base domain.
        $baseDomain = config('tenancy.domain', 'pos1.ph');
        if (str_ends_with($domain, '.' . $baseDomain) || $domain === $baseDomain) {
            return redirect()->back()
                ->with('error', "You cannot add a subdomain of {$baseDomain} as a custom domain.");
        }

        // Limit to 10 custom domains per tenant.
        $customCount = TenantDomain::where('tenant_id', $tenant->id)
            ->where('type', 'custom')
            ->count();

        if ($customCount >= 10) {
            return redirect()->back()
                ->with('error', 'Maximum of 10 custom domains per tenant reached.');
        }

        $domainRecord = TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain'    => $domain,
            'type'      => 'custom',
            'is_primary'=> false,
            'verified_at'=> null,
        ]);

        // Pre-generate the verification token so it's shown immediately.
        $this->verification->ensureToken($domainRecord);

        return redirect()->route('admin.domains.index')
            ->with('success', "Domain \"{$domain}\" added. Add the TXT record shown below to verify ownership.");
    }

    public function verify(TenantDomain $domain): RedirectResponse
    {
        $this->authoriseDomain($domain);

        if ($domain->type !== 'custom') {
            return redirect()->route('admin.domains.index')
                ->with('error', 'Platform subdomains do not require DNS verification.');
        }

        $verified = $this->verification->verify($domain);

        if ($verified) {
            $this->verification->markSslPending($domain);

            return redirect()->route('admin.domains.index')
                ->with('success', "Domain \"{$domain->domain}\" verified successfully! SSL provisioning is now pending.");
        }

        return redirect()->route('admin.domains.index')
            ->with('error', "DNS TXT record not found for \"{$domain->domain}\". Ensure the record is propagated (may take up to 48 hours) then try again.");
    }

    public function setPrimary(TenantDomain $domain): RedirectResponse
    {
        $this->authoriseDomain($domain);

        if (! $domain->isVerified()) {
            return redirect()->route('admin.domains.index')
                ->with('error', 'Only verified domains can be set as primary.');
        }

        $tenant = $this->tenantContext->currentOrFail();

        // Clear existing primary.
        TenantDomain::where('tenant_id', $tenant->id)
            ->where('is_primary', true)
            ->update(['is_primary' => false]);

        $domain->update(['is_primary' => true]);

        return redirect()->route('admin.domains.index')
            ->with('success', "\"{$domain->domain}\" is now your primary domain.");
    }

    public function destroy(TenantDomain $domain): RedirectResponse
    {
        $this->authoriseDomain($domain);

        if ($domain->type !== 'custom') {
            return redirect()->route('admin.domains.index')
                ->with('error', 'Platform subdomains cannot be removed.');
        }

        if ($domain->is_primary) {
            return redirect()->route('admin.domains.index')
                ->with('error', 'Set another domain as primary before removing this one.');
        }

        $domainName = $domain->domain;
        $domain->delete();

        return redirect()->route('admin.domains.index')
            ->with('success', "\"{$domainName}\" has been removed.");
    }

    // ── Internals ─────────────────────────────────────────────────────────────

    private function authoriseDomain(TenantDomain $domain): void
    {
        $tenant = $this->tenantContext->currentOrFail();

        if ((int) $domain->tenant_id !== (int) $tenant->id) {
            abort(404);
        }
    }
}
