<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashierGoal extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'cashier_id', 'period', 'target_amount'];

    protected function casts(): array
    {
        return ['target_amount' => 'integer'];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }
}
