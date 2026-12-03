<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int         $id
 * @property int         $tenant_id
 * @property int|null    $invoice_id
 * @property string      $gateway
 * @property string|null $gateway_payment_id
 * @property string|null $gateway_session_id
 * @property string      $status
 * @property int         $amount
 * @property string      $currency
 * @property string|null $payment_method
 * @property array|null  $metadata
 * @property Carbon|null $paid_at
 */
class BillingPayment extends Model
{
    use BelongsToTenant;

    protected $table = 'billing_payments';

    protected $fillable = [
        'tenant_id', 'invoice_id', 'gateway',
        'gateway_payment_id', 'gateway_session_id',
        'status', 'amount', 'currency', 'payment_method',
        'metadata', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'paid_at'  => 'datetime',
        ];
    }

    // ── Relationships ────────────────────────────────────────────────────────

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(BillingInvoice::class, 'invoice_id');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
