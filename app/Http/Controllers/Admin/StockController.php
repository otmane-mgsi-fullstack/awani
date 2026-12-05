<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Stock\StoreAdjustmentRequest;
use App\Http\Requests\Admin\Stock\UpdateAdjustmentRequest;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockController extends Controller
{
    /**
     * Journal global des entrées et sorties, avec filtres et pagination.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q'));
        $product = (string) $request->input('produit');
        $direction = (string) $request->input('sens');
        $reason = (string) $request->input('motif');

        $movements = StockMovement::query()
            ->with('product:id,name,sku,slug')
            ->when($q !== '', fn ($query) => $query->search($q))
            ->when($product !== '', fn ($query) => $query->ofProduct((int) $product))
            ->when(in_array($direction, ['in', 'out'], true), fn ($query) => $query->direction($direction))
            ->when(array_key_exists($reason, StockMovement::REASONS), fn ($query) => $query->reason($reason))
            ->latest('occurred_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $totals = StockMovement::query()
            ->select('direction', DB::raw('SUM(quantity) as total'))
            ->groupBy('direction')
            ->pluck('total', 'direction');

        $stats = [
            'entries' => (int) ($totals['in'] ?? 0),
            'exits' => (int) ($totals['out'] ?? 0),
            'movements' => StockMovement::query()->count(),
            'products' => Product::query()->where('stock_quantity', '>', 0)->count(),
        ];

        return view('admin.stock.index', compact(
            'movements', 'stats', 'q', 'product', 'direction', 'reason'
        ))->with('products', $this->productOptions());
    }

    /** Historique d'un seul produit. */
    public function product(Product $product, Request $request): View
    {
        $movements = $product->stockMovements()
            ->latest('occurred_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $totals = $product->stockMovements()
            ->select('direction', DB::raw('SUM(quantity) as total'))
            ->groupBy('direction')
            ->pluck('total', 'direction');

        return view('admin.stock.product', compact(
            'product', 'movements', 'totals'
        ));
    }

    public function create(Request $request): View
    {
        $selectedProduct = (int) $request->input('produit', 0);

        return view('admin.stock.form', [
            'movement' => new StockMovement([
                'product_id' => $selectedProduct ?: null,
                'direction' => StockMovement::DIRECTION_IN,
                'reason' => StockMovement::REASON_ADJUSTMENT,
                'occurred_at' => now(),
            ]),
            'products' => $this->productOptions(),
            'action' => route('admin.stock.store'),
            'method' => 'POST',
        ]);
    }

    public function store(StoreAdjustmentRequest $request, StockService $stock): RedirectResponse
    {
        $data = $request->validated();

        $stock->record(
            Product::query()->findOrFail($data['product_id']),
            $data['direction'],
            $data['reason'],
            (int) $data['quantity'],
            [
                'unit_cost' => $data['unit_cost'] ?? null,
                'occurred_at' => $data['occurred_at'] ?? now(),
                'note' => $data['note'] ?? null,
                'reference' => 'Ajustement manuel',
            ]
        );

        return redirect()->route('admin.stock.index')
            ->with('success', 'Mouvement de stock enregistré.');
    }

    public function edit(StockMovement $movement): View
    {
        abort_unless($movement->isEditable(), 404);

        return view('admin.stock.form', [
            'movement' => $movement,
            'products' => $this->productOptions(),
            'action' => route('admin.stock.update', $movement),
            'method' => 'PUT',
        ]);
    }

    /**
     * Met à jour un ajustement : le solde est corrigé du delta, sans
     * réécrire l'historique (un mouvement de correction est ajouté).
     */
    public function update(
        UpdateAdjustmentRequest $request,
        StockMovement $movement,
        StockService $stock
    ): RedirectResponse {
        $data = $request->validated();
        $oldProduct = $movement->product;
        $newProduct = Product::query()->findOrFail($data['product_id']);
        $note = 'Correction du mouvement #'.$movement->id;

        DB::transaction(function () use ($data, $movement, $stock, $oldProduct, $newProduct, $note) {
            if ($oldProduct->id !== $newProduct->id) {
                // Le produit change : on annule l'ancien effet puis on applique le nouveau.
                $stock->reverse($movement, 'adjustment_reversal', $note);
                $stock->record(
                    $newProduct,
                    $data['direction'],
                    'adjustment_correction',
                    (int) $data['quantity'],
                    ['reference' => $movement->reference, 'note' => $note]
                );
            } else {
                $delta = $movement->signedQuantity() * -1
                    + ($data['direction'] === StockMovement::DIRECTION_IN ? 1 : -1) * (int) $data['quantity'];

                if ($delta !== 0) {
                    $stock->record(
                        $newProduct,
                        $delta > 0 ? StockMovement::DIRECTION_IN : StockMovement::DIRECTION_OUT,
                        'adjustment_correction',
                        abs($delta),
                        ['reference' => $movement->reference, 'note' => $note]
                    );
                }
            }

            $movement->update([
                'product_id' => $newProduct->id,
                'product_name' => $newProduct->name,
                'direction' => $data['direction'],
                'reason' => $data['reason'],
                'quantity' => (int) $data['quantity'],
                'unit_cost' => $data['unit_cost'] ?? null,
                'occurred_at' => $data['occurred_at'] ?? $movement->occurred_at,
                'note' => $data['note'] ?? null,
                'balance_after' => $newProduct->stock_quantity,
            ]);
        });

        return redirect()->route('admin.stock.index')
            ->with('success', 'Ajustement mis à jour.');
    }

    /** Supprime un ajustement en annulant son effet sur le stock. */
    public function destroy(StockMovement $movement, StockService $stock): RedirectResponse
    {
        abort_unless($movement->isEditable(), 404);

        DB::transaction(function () use ($movement, $stock) {
            $stock->reverse($movement, 'adjustment_reversal', 'Annulation du mouvement #'.$movement->id);
            $movement->delete();
        });

        return redirect()->route('admin.stock.index')
            ->with('success', 'Ajustement annulé et supprimé.');
    }

    /**
     * @return \Illuminate\Support\Collection<int, Product>
     */
    private function productOptions()
    {
        return Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku']);
    }
}
