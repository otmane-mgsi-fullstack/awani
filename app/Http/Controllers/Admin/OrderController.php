<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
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

        $stats = [
            'total' => Order::query()->count(),
            'pending' => Order::query()->where('status', 'pending')->count(),
            'confirmed' => Order::query()->where('status', 'confirmed')->count(),
            'shipped' => Order::query()->where('status', 'shipped')->count(),
            'delivered' => Order::query()->where('status', 'delivered')->count(),
            'cancelled' => Order::query()->where('status', 'cancelled')->count(),
            'returned' => Order::query()->where('status', 'returned')->count(),
        ];

        return view('admin.orders.index', compact('orders', 'stats', 'q', 'status', 'sort'));
    }
}
