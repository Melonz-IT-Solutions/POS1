<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property int         $id
 * @property int         $tenant_id
 * @property string      $name
 * @property string      $token_hash
 * @property \Carbon\Carbon|null $last_used_at
 * @property \Carbon\Carbon|null $expires_at
 */
class ApiKey extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'name', 'token_hash', 'last_used_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at'   => 'datetime',
        ];
    }

    /**
     * Generate a new raw token and return both the raw value (shown once)
     * and the hash (stored in DB).
     *
     * @return array{raw: string, hash: string}
     */
    public static function generateToken(): array
    {
        $raw  = 'pos1_' . Str::random(40);
        $hash = hash('sha256', $raw);

        return ['raw' => $raw, 'hash' => $hash];
    }

    public static function findByRawToken(string $raw): ?self
    {
        $hash = hash('sha256', $raw);

        return static::allTenants()->where('token_hash', $hash)->first();
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
