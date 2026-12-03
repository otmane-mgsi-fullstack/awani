<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandController extends Controller
{
    /**
     * Marques du catalogue.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q'));
        $status = (string) $request->input('statut');

        $brands = Brand::query()
            ->withCount('products')
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->when($status === 'actives', fn ($query) => $query->where('is_active', true))
            ->when($status === 'masquees', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total' => Brand::query()->count(),
            'active' => Brand::query()->where('is_active', true)->count(),
            'products' => Brand::query()->withCount('products')->get()->sum('products_count'),
        ];

        return view('admin.brands.index', compact('brands', 'stats', 'q', 'status'));
    }
}
