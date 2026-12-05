<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class StockPurchase extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'purchase_price' => 'float',
            'selling_price' => 'float',
            'profit' => 'float',
            'purchase_date' => 'date',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }

    public function totalCost(): float
    {
        return $this->purchase_price * $this->quantity;
    }

    /** Marge unitaire x quantité, recalculée à partir des prix courants. */
    public function computedProfit(): float
    {
        return ($this->selling_price - $this->purchase_price) * $this->quantity;
    }
}
