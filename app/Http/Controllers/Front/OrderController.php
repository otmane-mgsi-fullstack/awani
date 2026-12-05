<?php

namespace App\Http\Controllers\Front;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Front\StoreOrderRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Enregistre une commande (un seul produit, sans compte client).
     * La sortie de stock est tracée dans le journal via StockService.
     */
    public function store(
        StoreOrderRequest $request,
        Product $product,
        StockService $stock
    ): RedirectResponse {
        abort_unless(Setting::current()->order_form_enabled, 404);
        abort_unless($product->is_active, 404);

        if ($product->isOutOfStock()) {
            return back()
                ->withErrors(['quantity' => 'Ce produit est momentanément en rupture de stock.'])
                ->withInput();
        }

        $data = $request->validated();

        try {
            $order = DB::transaction(function () use ($data, $product, $stock) {
                $order = Order::create([
                    'product_id' => $product->id,
                    'order_number' => $this->generateOrderNumber(),
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'unit_price' => $product->price,
                    'quantity' => (int) $data['quantity'],
                    'total' => $product->price * (int) $data['quantity'],
                    'customer_name' => $data['name'],
                    'customer_phone' => $data['phone'],
                    'city' => $data['city'],
                    'address' => $data['address'],
                    'notes' => $data['notes'] ?? null,
                    'status' => 'pending',
                ]);

                $stock->record(
                    $product,
                    StockMovement::DIRECTION_OUT,
                    StockMovement::REASON_SALE,
                    (int) $data['quantity'],
                    [
                        'unit_cost' => $product->cost_price,
                        'reference' => $order->order_number,
                        'reference_model' => $order,
                        'note' => 'Vente client : '.$order->customer_name,
                    ]
                );

                return $order;
            });
        } catch (InsufficientStockException $exception) {
            return back()
                ->withErrors(['quantity' => 'Le stock a changé, seules '.$exception->available.' unité(s) sont encore disponibles.'])
                ->withInput();
        }

        return redirect()->route('order.thanks', $order->order_number);
    }

    /** Page de confirmation. */
    public function thanks(string $orderNumber): View
    {
        $order = Order::query()
            ->with('product')
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return view('front.thanks', compact('order'));
    }

    /** Numéro de commande lisible et unique : AW-20261202-XXXXX. */
    protected function generateOrderNumber(): string
    {
        do {
            $number = 'AW-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
