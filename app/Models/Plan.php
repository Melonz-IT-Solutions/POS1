<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int         $id
 * @property string      $code
 * @property string      $name
 * @property int         $price_monthly
 * @property int         $price_yearly
 * @property int|null    $max_products
 * @property int|null    $max_users
 * @property int|null    $max_monthly_transactions
 * @property bool        $is_active
 * @property int         $sort_order
 */
class Plan extends Model
{
    protected $fillable = [
        'code', 'name', 'price_monthly', 'price_yearly',
        'max_products', 'max_users', 'max_monthly_transactions', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class, 'plan_feature');
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function hasFeature(string $key): bool
    {
        return $this->features->contains('key', $key);
    }
}
