<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Une ligne du journal de stock.
 *
 * `quantity` est toujours positive : le sens est donné par `direction`.
 * `balance_after` conserve le solde du produit juste après le mouvement,
 * ce qui permet d'afficher un historique lisible sans recalcul coûteux.
 */
class StockMovement extends Model
{
    public const DIRECTION_IN = 'in';

    public const DIRECTION_OUT = 'out';

    public const REASON_INITIAL = 'initial';

    public const REASON_PURCHASE = 'purchase';

    public const REASON_SALE = 'sale';

    public const REASON_ADJUSTMENT = 'adjustment';

    /** @var array<string, string> */
    public const REASONS = [
        'initial' => 'Stock initial',
        'purchase' => 'Achat fournisseur',
        'purchase_adjustment' => 'Correction achat',
        'purchase_reversal' => 'Annulation achat',
        'sale' => 'Vente',
        'sale_cancel' => 'Annulation commande',
        'sale_return' => 'Retour commande',
        'sale_reopen' => 'Réouverture commande',
        'adjustment' => 'Ajustement',
        'adjustment_correction' => 'Correction ajustement',
        'adjustment_reversal' => 'Annulation ajustement',
        'damage' => 'Casse',
        'loss' => 'Perte',
        'return' => 'Retour produit',
    ];

    /** @var array<int, string> */
    public const MANUAL_REASONS = [
        'adjustment', 'adjustment_correction', 'adjustment_reversal',
        'damage', 'loss', 'return',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_cost' => 'float',
            'balance_after' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    // -----------------------------------------------------------------
    // Scopes
    // -----------------------------------------------------------------

    public function scopeOfProduct(Builder $query, int $productId): Builder
    {
        return $query->where('product_id', $productId);
    }

    public function scopeDirection(Builder $query, string $direction): Builder
    {
        return $query->where('direction', $direction);
    }

    public function scopeReason(Builder $query, string $reason): Builder
    {
        return $query->where('reason', $reason);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function (Builder $sub) use ($term) {
            $sub->where('product_name', 'like', '%'.$term.'%')
                ->orWhere('reference', 'like', '%'.$term.'%')
                ->orWhere('note', 'like', '%'.$term.'%');
        });
    }

    public function scopeManual(Builder $query): Builder
    {
        return $query->whereIn('reason', self::MANUAL_REASONS);
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    public function isIn(): bool
    {
        return $this->direction === self::DIRECTION_IN;
    }

    public function isOut(): bool
    {
        return $this->direction === self::DIRECTION_OUT;
    }

    public function isEditable(): bool
    {
        return in_array($this->reason, self::MANUAL_REASONS, true);
    }

    /** Quantité signée : +n pour une entrée, -n pour une sortie. */
    public function signedQuantity(): int
    {
        return ($this->isIn() ? 1 : -1) * $this->quantity;
    }

    public function directionLabel(): string
    {
        return $this->isIn() ? 'Entrée' : 'Sortie';
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }
}
