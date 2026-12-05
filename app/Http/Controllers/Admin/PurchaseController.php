<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Purchase\StorePurchaseRequest;
use App\Http\Requests\Admin\Purchase\UpdatePurchaseRequest;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockPurchase;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    /** Achats fournisseurs = entrées de stock. */
    public function index(Request $request): View
    {
        $q = $request->query('q', '');
        $supplier = $request->query('fournisseur', '');

        $purchases = StockPurchase::query()
            ->with([
                'product:id,name,sku',
                'invoice:id,invoice_number,supplier,invoice_date,total_amount',
            ])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('product_name', 'like', '%'.$q.'%')
                        ->orWhereHas('invoice', fn ($invoice) => $invoice
                            ->where('invoice_number', 'like', '%'.$q.'%')
                            ->orWhere('supplier', 'like', '%'.$q.'%'));
                });
            })
            ->when($supplier !== '', fn ($query) => $query->whereHas(
                'invoice',
                fn ($invoice) => $invoice->where('supplier', $supplier)
            ))
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'purchases' => StockPurchase::query()->count(),
            'quantity' => (int) StockPurchase::query()->sum('quantity'),
            'cost' => (float) DB::table('stock_purchases')->sum(DB::raw('purchase_price * quantity')),
            'invoices' => Invoice::query()->count(),
        ];

        $suppliers = Invoice::query()
            ->whereNotNull('supplier')
            ->distinct()
            ->orderBy('supplier')
            ->pluck('supplier');

        return view('admin.purchases.index', compact('purchases', 'stats', 'suppliers', 'q', 'supplier'));
    }

    public function create(): View
    {
        return view('admin.purchases.form', [
            'purchase' => new StockPurchase(['purchase_date' => now()->toDateString()]),
            'products' => $this->productOptions(),
            'action' => route('admin.purchases.store'),
            'method' => 'POST',
        ]);
    }

    public function store(StorePurchaseRequest $request, StockService $stock): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $stock) {
            $invoice = $this->resolveInvoice($data);
            $product = Product::query()->findOrFail($data['product_id']);

            $purchase = StockPurchase::create([
                'invoice_id' => $invoice?->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => (int) $data['quantity'],
                'purchase_price' => $data['purchase_price'],
                'selling_price' => $data['selling_price'],
                'profit' => ((float) $data['selling_price'] - (float) $data['purchase_price']) * (int) $data['quantity'],
                'purchase_date' => $data['purchase_date'],
                'notes' => $data['notes'] ?? null,
            ]);

            $stock->record(
                $product,
                StockMovement::DIRECTION_IN,
                StockMovement::REASON_PURCHASE,
                (int) $data['quantity'],
                [
                    'unit_cost' => $data['purchase_price'],
                    'occurred_at' => $data['purchase_date'],
                    'reference' => $invoice?->invoice_number ?: 'Achat direct',
                    'reference_model' => $purchase,
                    'note' => $data['notes'] ?? null,
                ]
            );

            $invoice?->recalculateTotal();
        });

        return redirect()->route('admin.purchases.index')
            ->with('success', 'Achat enregistré : le stock a été augmenté.');
    }

    public function edit(StockPurchase $purchase): View
    {
        return view('admin.purchases.form', [
            'purchase' => $purchase,
            'products' => $this->productOptions(),
            'action' => route('admin.purchases.update', $purchase),
            'method' => 'PUT',
            'invoiceNumber' => $purchase->invoice?->invoice_number,
            'supplier' => $purchase->invoice?->supplier,
        ]);
    }

    public function update(
        UpdatePurchaseRequest $request,
        StockPurchase $purchase,
        StockService $stock
    ): RedirectResponse {
        $data = $request->validated();
        $oldInvoice = $purchase->invoice;
        $oldProduct = $purchase->product;
        $oldQuantity = $purchase->quantity;

        DB::transaction(function () use ($data, $purchase, $stock, $oldInvoice, $oldProduct, $oldQuantity) {
            $invoice = $this->resolveInvoice($data);
            $product = Product::query()->findOrFail($data['product_id']);

            $purchase->update([
                'invoice_id' => $invoice?->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => (int) $data['quantity'],
                'purchase_price' => $data['purchase_price'],
                'selling_price' => $data['selling_price'],
                'profit' => ((float) $data['selling_price'] - (float) $data['purchase_price']) * (int) $data['quantity'],
                'purchase_date' => $data['purchase_date'],
                'notes' => $data['notes'] ?? null,
            ]);

            $reference = [
                'reference' => $invoice?->invoice_number ?: 'Achat direct',
                'reference_model' => $purchase,
                'occurred_at' => $data['purchase_date'],
                'unit_cost' => $data['purchase_price'],
                'note' => $data['notes'] ?? null,
            ];

            if ($oldProduct->id !== $product->id) {
                $net = StockService::netFor(StockPurchase::class, $purchase->id);

                if ($net > 0) {
                    $stock->record(
                        $oldProduct,
                        StockMovement::DIRECTION_OUT,
                        'purchase_reversal',
                        $net,
                        ['reference' => $oldInvoice?->invoice_number ?: 'Achat direct']
                    );
                }

                $stock->record(
                    $product,
                    StockMovement::DIRECTION_IN,
                    'purchase_adjustment',
                    (int) $data['quantity'],
                    $reference
                );
            } else {
                $delta = (int) $data['quantity'] - $oldQuantity;

                if ($delta !== 0) {
                    $stock->record(
                        $product,
                        $delta > 0 ? StockMovement::DIRECTION_IN : StockMovement::DIRECTION_OUT,
                        'purchase_adjustment',
                        abs($delta),
                        $reference
                    );
                }
            }

            $oldInvoice?->recalculateTotal();
            if ($invoice && $invoice->id !== $oldInvoice?->id) {
                $invoice->recalculateTotal();
            }
        });

        return redirect()->route('admin.purchases.index')
            ->with('success', 'Achat mis à jour, stock ajusté.');
    }

    public function destroy(StockPurchase $purchase, StockService $stock): RedirectResponse
    {
        $invoice = $purchase->invoice;

        DB::transaction(function () use ($purchase, $stock, $invoice) {
            $net = StockService::netFor(StockPurchase::class, $purchase->id);

            if ($net > 0) {
                $stock->record(
                    $purchase->product,
                    StockMovement::DIRECTION_OUT,
                    'purchase_reversal',
                    $net,
                    ['reference' => $invoice?->invoice_number ?: 'Achat direct']
                );
            } elseif ($net < 0) {
                $stock->record(
                    $purchase->product,
                    StockMovement::DIRECTION_IN,
                    'purchase_reversal',
                    abs($net),
                    ['reference' => $invoice?->invoice_number ?: 'Achat direct']
                );
            }

            $purchase->delete();
            $invoice?->recalculateTotal();
        });

        return redirect()->route('admin.purchases.index')
            ->with('success', 'Achat supprimé : le stock a été régularisé.');
    }

    /**
     * Crée ou réutilise la facture fournisseur associée à l'achat.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveInvoice(array $data): ?Invoice
    {
        $number = trim((string) ($data['invoice_number'] ?? ''));

        if ($number === '') {
            return null;
        }

        $invoice = Invoice::query()->firstOrCreate(
            ['invoice_number' => $number],
            [
                'supplier' => ($data['supplier'] ?? null) ?: 'Sans fournisseur',
                'invoice_date' => $data['purchase_date'],
                'total_amount' => 0,
            ]
        );

        $invoice->update([
            'supplier' => ($data['supplier'] ?? null) ?: $invoice->supplier,
            'invoice_date' => $data['purchase_date'],
        ]);

        return $invoice;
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
