<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTakeItem extends Model
{
    protected $fillable = ['stock_take_id', 'product_id', 'expected_quantity', 'counted_quantity', 'variance'];

    protected static function booted(): void
    {
        static::saving(function (self $item) {
            $item->variance = $item->counted_quantity - $item->expected_quantity;
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stockTake(): BelongsTo
    {
        return $this->belongsTo(StockTake::class);
    }
}
