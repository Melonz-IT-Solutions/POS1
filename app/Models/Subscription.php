<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int         $id
 * @property int         $tenant_id
 * @property int         $plan_id
 * @property string      $interval
 * @property string      $status
 * @property string      $gateway
 * @property string|null $gateway_session_id
 * @property Carbon|null $current_period_start
 * @property Carbon|null $current_period_end
 * @property bool        $cancel_at_period_end
 * @property Carbon|null $canceled_at
 */
class Subscription extends Model
{
    use BelongsToTenant;

    protected $table = 'subscriptions';

    protected $fillable = [
        'tenant_id', 'plan_id', 'interval', 'status', 'gateway',
        'gateway_session_id', 'current_period_start', 'current_period_end',
        'cancel_at_period_end', 'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'current_period_start' => 'datetime',
            'current_period_end'   => 'datetime',
            'canceled_at'          => 'datetime',
            'cancel_at_period_end' => 'boolean',
        ];
    }

    // ── Relationships ────────────────────────────────────────────────────────

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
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

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isCanceled(): bool
    {
        return $this->status === 'canceled';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired'
            || ($this->current_period_end !== null && $this->current_period_end->isPast() && ! $this->isActive());
    }

    public function daysUntilRenewal(): int
    {
        if (! $this->current_period_end) {
            return 0;
        }

        return max(0, (int) now()->diffInDays($this->current_period_end, false));
    }
}
