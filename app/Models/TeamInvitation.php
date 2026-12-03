<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int         $id
 * @property int         $tenant_id
 * @property string      $email
 * @property string      $role
 * @property string      $token
 * @property int|null    $invited_by_user_id
 * @property Carbon|null $accepted_at
 * @property Carbon      $expires_at
 */
class TeamInvitation extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'email', 'role', 'token', 'invited_by_user_id', 'accepted_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'expires_at'  => 'datetime',
        ];
    }

    // ── Relationships ────────────────────────────────────────────────────────

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function hasExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function hasBeenAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function isPending(): bool
    {
        return ! $this->hasBeenAccepted() && ! $this->hasExpired();
    }

    public static function generateToken(): string
    {
        return Str::random(64);
    }
}
