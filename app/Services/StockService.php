<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Point d'entrée unique de toute modification de `products.stock_quantity`.
 *
 * Chaque appel verrouille la ligne produit, met à jour le solde et écrit
 * une ligne dans le journal dans la même transaction.
 */
class StockService
{
    /**
     * @param  array{
     *     unit_cost?: float|int|null,
     *     note?: string|null,
     *     reference?: string|null,
     *     occurred_at?: Carbon|string|null,
     *     reference_model?: Model|null
     * }  $attributes
     */
    public function record(
        Product $product,
        string $direction,
        string $reason,
        int $quantity,
        array $attributes = []
    ): StockMovement {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('La quantité d’un mouvement doit être positive.');
        }

        if (! in_array($direction, [StockMovement::DIRECTION_IN, StockMovement::DIRECTION_OUT], true)) {
            throw new InvalidArgumentException('Sens de mouvement invalide.');
        }

        if (! array_key_exists($reason, StockMovement::REASONS)) {
            throw new InvalidArgumentException('Motif de mouvement invalide.');
        }

        return DB::transaction(function () use ($product, $direction, $reason, $quantity, $attributes) {
            // lockForUpdate empêche deux ventes concurrentes de dépasser le stock.
            $locked = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($direction === StockMovement::DIRECTION_OUT && $locked->stock_quantity < $quantity) {
                throw new InsufficientStockException($locked, $quantity, $locked->stock_quantity);
            }

            $balance = $locked->stock_quantity
                + ($direction === StockMovement::DIRECTION_IN ? $quantity : -$quantity);

            $locked->update(['stock_quantity' => $balance]);
            $product->forceFill(['stock_quantity' => $balance]);

            $referenceModel = $attributes['reference_model'] ?? null;

            return StockMovement::create([
                'product_id' => $locked->id,
                'product_name' => $locked->name,
                'direction' => $direction,
                'reason' => $reason,
                'quantity' => $quantity,
                'unit_cost' => $attributes['unit_cost'] ?? null,
                'balance_after' => $balance,
                'reference' => $attributes['reference'] ?? null,
                'reference_type' => $referenceModel?->getMorphClass(),
                'reference_id' => $referenceModel?->getKey(),
                'note' => $attributes['note'] ?? null,
                'occurred_at' => $attributes['occurred_at'] ?? now(),
            ]);
        });
    }

    /** Crée le mouvement inverse d'un mouvement existant. */
    public function reverse(
        StockMovement $movement,
        string $reason,
        ?string $note = null,
        ?Model $referenceModel = null
    ): StockMovement {
        return $this->record(
            $movement->product,
            $movement->isIn() ? StockMovement::DIRECTION_OUT : StockMovement::DIRECTION_IN,
            $reason,
            $movement->quantity,
            [
                'unit_cost' => $movement->unit_cost,
                'reference' => $movement->reference,
                'note' => $note,
                'reference_model' => $referenceModel,
            ]
        );
    }

    /**
     * Sold net d'une référence (commande, achat, ...) en une seule requête.
     * Positif : stock actuellement engaged ; négatif : stock restitué.
     */
    public static function netFor(string $type, int $id): int
    {
        return (int) (StockMovement::query()
            ->where('reference_type', $type)
            ->where('reference_id', $id)
            ->selectRaw('COALESCE(SUM(CASE WHEN direction = ? THEN quantity ELSE -quantity END), 0) as net', [StockMovement::DIRECTION_IN])
            ->value('net') ?? 0);
    }
}
