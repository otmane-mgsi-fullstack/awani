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

    /** Recalcule le total de la facture en une seule requête agrégée. */
    public function recalculateTotal(): void
    {
        $total = $this->purchases()
            ->selectRaw('COALESCE(SUM(purchase_price * quantity), 0) as total')
            ->value('total');

        $this->update(['total_amount' => (float) $total]);
    }
}
