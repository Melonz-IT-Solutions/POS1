<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property int      $id
 * @property int      $tenant_id
 * @property string   $url
 * @property string   $secret
 * @property string[] $events
 * @property bool     $is_active
 * @property string|null $description
 */
class WebhookEndpoint extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'url', 'secret', 'events', 'is_active', 'description',
    ];

    protected function casts(): array
    {
        return [
            'events'    => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function listensTo(string $event): bool
    {
        return in_array($event, $this->events ?? [], true);
    }

    public static function generateSecret(): string
    {
        return Str::random(32);
    }
}
