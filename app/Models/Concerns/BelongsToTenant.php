<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Apply this trait to every business model that belongs to a tenant.
 *
 * Effects:
 *  - Registers TenantScope as a global scope → all queries are tenant-filtered
 *    when a tenant is present in TenantContext.
 *  - Auto-fills tenant_id on the `creating` event.
 *  - Exposes scopeWithoutTenantScope() and static::allTenants() for super-admin
 *    / seed / migration code that must bypass isolation.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function (Model $model) {
            if (empty($model->tenant_id)) {
                $tenant = app(TenantContext::class)->current();
                if ($tenant !== null) {
                    $model->tenant_id = $tenant->id;
                }
            }
        });
    }

    // ── Convenience query helpers ────────────────────────────────────────────

    /** Query builder with the tenant scope removed (for super-admin/jobs). */
    public static function allTenants(): Builder
    {
        return static::withoutGlobalScope(TenantScope::class);
    }

    /** Scope alias for inline use: Product::query()->withoutTenantScope()... */
    public function scopeWithoutTenantScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class);
    }

    // ── Relationship ─────────────────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Tenant::class);
    }
}
