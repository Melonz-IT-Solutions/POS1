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
 * @property int|null    $subscription_id
 * @property string      $number
 * @property string      $status
 * @property string      $interval
 * @property int         $amount_due
 * @property int         $amount_paid
 * @property string      $currency
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property Carbon|null $due_at
 * @property Carbon|null $paid_at
 */
class BillingInvoice extends Model
{
    use BelongsToTenant;

    protected $table = 'billing_invoices';

    protected $fillable = [
        'tenant_id', 'subscription_id', 'number', 'status', 'interval',
        'amount_due', 'amount_paid', 'currency',
        'period_start', 'period_end', 'due_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'datetime',
            'period_end'   => 'datetime',
            'due_at'       => 'datetime',
            'paid_at'      => 'datetime',
        ];
    }

    // ── Relationships ────────────────────────────────────────────────────────

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BillingPayment::class, 'invoice_id');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
