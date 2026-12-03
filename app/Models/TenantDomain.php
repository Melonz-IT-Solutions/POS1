<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int         $id
 * @property int         $tenant_id
 * @property string      $domain
 * @property string      $type                 subdomain|custom
 * @property bool        $is_primary
 * @property Carbon|null $verified_at
 * @property string|null $verification_token
 * @property Carbon|null $verification_checked_at
 * @property string      $ssl_status           none|pending|active|failed
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TenantDomain extends Model
{
    protected $fillable = [
        'tenant_id', 'domain', 'type', 'is_primary', 'verified_at',
        'verification_token', 'verification_checked_at', 'ssl_status',
    ];

    protected function casts(): array
    {
        return [
            'is_primary'               => 'boolean',
            'verified_at'              => 'datetime',
            'verification_checked_at'  => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function isSslActive(): bool
    {
        return $this->ssl_status === 'active';
    }

    public function isCustom(): bool
    {
        return $this->type === 'custom';
    }
}
