<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'total_amount' => 'float',
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(StockPurchase::class);
    }
}
