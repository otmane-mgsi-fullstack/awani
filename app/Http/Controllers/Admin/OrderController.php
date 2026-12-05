<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Order\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Commandes de la boutique.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q'));
        $status = (string) $request->input('statut');
        $sort = (string) $request->input('tri', 'recent');

        $orders = Order::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('order_number', 'like', '%'.$q.'%')
                        ->orWhere('customer_name', 'like', '%'.$q.'%')
                        ->orWhere('customer_phone', 'like', '%'.$q.'%')
                        ->orWhere('product_name', 'like', '%'.$q.'%');
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status));

        $orders = match ($sort) {
            'ancien' => $orders->oldest(),
            'total_desc' => $orders->orderByDesc('total'),
            'total_asc' => $orders->orderBy('total'),
            default => $orders->latest(),
        };

        $orders = $orders->paginate(15)->withQueryString();

        $stats = Order::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [
            'total' => $stats->sum(),
            'pending' => (int) ($stats['pending'] ?? 0),
            'confirmed' => (int) ($stats['confirmed'] ?? 0),
            'shipped' => (int) ($stats['shipped'] ?? 0),
            'delivered' => (int) ($stats['delivered'] ?? 0),
            'cancelled' => (int) ($stats['cancelled'] ?? 0),
            'returned' => (int) ($stats['returned'] ?? 0),
        ];

        return view('admin.orders.index', compact('orders', 'stats', 'q', 'status', 'sort'));
    }

    /**
     * Change le statut d'une commande et régularise le stock si la commande
     * passe en annulée/retournée (ou est réouverte).
     */
    public function updateStatus(
        UpdateOrderStatusRequest $request,
        Order $order,
        StockService $stock
    ): RedirectResponse {
        $data = $request->validated();
        $previous = $order->status;
        $next = $data['status'];

        DB::transaction(function () use ($data, $order, $previous, $next, $stock) {
            $order->update([
                'status' => $next,
                'admin_notes' => $data['admin_notes'] ?? $order->admin_notes,
            ]);

            if ($previous === $next || ! $order->product) {
                return;
            }

            $net = StockService::netFor(Order::class, $order->id);
            $wasReleased = in_array($previous, ['cancelled', 'returned'], true);
            $isReleased = in_array($next, ['cancelled', 'returned'], true);

            if ($isReleased && ! $wasReleased && $net < 0) {
                $stock->record(
                    $order->product,
                    StockMovement::DIRECTION_IN,
                    $next === 'returned' ? 'sale_return' : 'sale_cancel',
                    abs($net),
                    [
                        'unit_cost' => $order->unit_price,
                        'reference' => $order->order_number,
                        'reference_model' => $order,
                        'note' => 'Régularisation suite au passage en '.$next.'.',
                    ]
                );
            } elseif (! $isReleased && $wasReleased && $net >= 0) {
                $stock->record(
                    $order->product,
                    StockMovement::DIRECTION_OUT,
                    'sale_reopen',
                    $order->quantity,
                    [
                        'unit_cost' => $order->unit_price,
                        'reference' => $order->order_number,
                        'reference_model' => $order,
                        'note' => 'Commande réouverte.',
                    ]
                );
            }
        });

        return back()->with('success', 'Statut de la commande mis à jour.');
    }
}
