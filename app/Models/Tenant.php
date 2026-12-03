<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int         $id
 * @property string      $name
 * @property string      $slug
 * @property string      $status
 * @property int|null    $owner_user_id
 * @property int|null    $plan_id
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Tenant extends Model
{
    protected $fillable = [
        'name', 'slug', 'status', 'owner_user_id', 'plan_id', 'trial_ends_at',
        'onboarding_dismissed_at',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at'            => 'datetime',
            'onboarding_dismissed_at'  => 'datetime',
        ];
    }

    public function onboardingDismissed(): bool
    {
        return $this->onboarding_dismissed_at !== null;
    }

    // ── Relationships ────────────────────────────────────────────────────────

    public function domains(): HasMany
    {
        return $this->hasMany(TenantDomain::class);
    }

    public function primaryDomain(): HasOne
    {
        return $this->hasOne(TenantDomain::class)->where('is_primary', true);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->where('status', 'active')
            ->latestOfMany();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isOnTrial(): bool
    {
        return $this->trial_ends_at !== null && $this->trial_ends_at->isFuture();
    }

    public function trialDaysLeft(): int
    {
        if (! $this->isOnTrial()) {
            return 0;
        }

        return (int) now()->diffInDays($this->trial_ends_at, false);
    }

    // ── Entitlement delegates ─────────────────────────────────────────────────

    public function can(string $featureKey): bool
    {
        return app(\App\Services\EntitlementService::class)->can($this, $featureKey);
    }

    public function withinLimit(string $metric): bool
    {
        return app(\App\Services\EntitlementService::class)->withinLimit($this, $metric);
    }
}
