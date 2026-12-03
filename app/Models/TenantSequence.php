<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Row-locked counter per (tenant, type, date).
 * Managed exclusively by TenantSequenceService — do not write directly.
 *
 * @property int    $id
 * @property int    $tenant_id
 * @property string $type      receipt|hold|refund|po
 * @property string $date      YYYYMMDD
 * @property int    $next_val
 */
class TenantSequence extends Model
{
    protected $fillable = ['tenant_id', 'type', 'date', 'next_val'];

    protected function casts(): array
    {
        return [
            'next_val' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
