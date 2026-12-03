<?php

namespace App\Services;

use App\Models\Tenant;

/**
 * Singleton that holds the current request's resolved tenant.
 *
 * Set once by ResolveTenant middleware. Read by TenantScope and anywhere else
 * that needs to know the active tenant (jobs, commands, etc.).
 */
class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function setById(int $tenantId): void
    {
        $this->tenant = Tenant::findOrFail($tenantId);
    }

    public function current(): ?Tenant
    {
        return $this->tenant;
    }

    public function currentOrFail(): Tenant
    {
        if ($this->tenant === null) {
            abort(500, 'No tenant in context.');
        }

        return $this->tenant;
    }

    public function clear(): void
    {
        $this->tenant = null;
    }

    /** Run a callback with a specific tenant, then restore the previous one. */
    public function runAs(Tenant $tenant, callable $callback): mixed
    {
        $previous = $this->tenant;
        $this->tenant = $tenant;

        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
        }
    }
}
