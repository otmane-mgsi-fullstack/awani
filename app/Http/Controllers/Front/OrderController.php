<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Enregistre une commande (un seul produit, sans compte client).
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        // Le formulaire n'existe que s'il est activé dans les réglages.
        abort_unless(Setting::current()->order_form_enabled, 404);
        abort_unless($product->is_active, 404);

        if ($product->isOutOfStock()) {
            return back()
                ->withErrors(['quantity' => 'Ce produit est momentanément en rupture de stock.'])
                ->withInput();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.$product->stock_quantity],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Merci d’indiquer votre nom.',
            'phone.required' => 'Merci d’indiquer votre téléphone.',
            'city.required' => 'Merci d’indiquer votre ville.',
            'address.required' => 'Merci d’indiquer votre adresse.',
            'quantity.required' => 'Merci d’indiquer la quantité souhaitée.',
            'quantity.min' => 'La quantité minimale est 1.',
            'quantity.max' => 'La quantité demandée dépasse le stock disponible.',
        ]);

        $order = DB::transaction(function () use ($data, $product) {
            // Décrémente le stock du produit commandé.
            $product->decrement('stock_quantity', (int) $data['quantity']);

            return Order::create([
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
        });

        return redirect()->route('order.thanks', $order->order_number);
    }

    /**
     * Page de confirmation.
     */
    public function thanks(string $orderNumber): View
    {
        $order = Order::query()
            ->with('product')
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return view('front.thanks', compact('order'));
    }

    /**
     * Numéro de commande lisible et unique : AW-20261202-XXXXX.
     */
    protected function generateOrderNumber(): string
    {
        do {
            $number = 'AW-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
