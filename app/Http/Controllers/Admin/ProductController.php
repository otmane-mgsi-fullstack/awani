<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Product\StoreProductRequest;
use App\Http\Requests\Admin\Product\UpdateProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Catalogue : liste, filtres et état du stock.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q'));
        $category = (string) $request->input('categorie');
        $brand = (string) $request->input('marque');
        $status = (string) $request->input('statut');
        $sort = (string) $request->input('tri', 'recent');

        $products = Product::query()
            ->with(['category', 'brand', 'images'])
            ->withSum('orders as sales_count', 'quantity')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', '%'.$q.'%')
                        ->orWhere('sku', 'like', '%'.$q.'%');
                });
            })
            ->when($category !== '', fn ($query) => $query->whereHas(
                'category',
                fn ($categoryQuery) => $categoryQuery->where('slug', $category)
            ))
            ->when($brand !== '', fn ($query) => $query->whereHas(
                'brand',
                fn ($brandQuery) => $brandQuery->where('slug', $brand)
            ))
            ->when($status === 'actifs', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactifs', fn ($query) => $query->where('is_active', false))
            ->when($status === 'faible', fn ($query) => $query
                ->where('stock_quantity', '>', 0)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold'))
            ->when($status === 'rupture', fn ($query) => $query->where('stock_quantity', '<=', 0));

        $products = match ($sort) {
            'prix_asc' => $products->orderBy('price'),
            'prix_desc' => $products->orderByDesc('price'),
            'stock_asc' => $products->orderBy('stock_quantity'),
            'nom' => $products->orderBy('name'),
            default => $products->latest(),
        };

        $products = $products->paginate(12)->withQueryString();

        // Un seul agrégat groupé pour les 4 compteurs.
        $counts = Product::query()
            ->selectRaw('SUM(is_active = 1) as active,
                SUM(stock_quantity > 0 AND stock_quantity <= low_stock_threshold) as low,
                SUM(stock_quantity <= 0) as out_of_stock,
                COUNT(*) as total')
            ->first();

        $stats = [
            'total' => (int) $counts->total,
            'active' => (int) $counts->active,
            'low' => (int) $counts->low,
            'out' => (int) $counts->out_of_stock,
        ];

        return view('admin.products.index', compact(
            'products', 'stats', 'q', 'category', 'brand', 'status', 'sort'
        ))->with([
            'categories' => Category::query()->orderBy('position')->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product([
                'is_active' => true,
                'low_stock_threshold' => 5,
            ]),
            'categories' => $this->categoryOptions(),
            'brands' => $this->brandOptions(),
            'action' => route('admin.products.store'),
            'method' => 'POST',
        ]);
    }

    public function store(StoreProductRequest $request, StockService $stock): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request, $stock) {
            $product = Product::create([
                'category_id' => $data['category_id'],
                'brand_id' => $data['brand_id'] ?? null,
                'name' => $data['name'],
                'slug' => $data['slug'],
                'sku' => $data['sku'],
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'compare_price' => $data['compare_price'] ?? null,
                'cost_price' => $data['cost_price'] ?? null,
                'stock_quantity' => 0,
                'low_stock_threshold' => $data['low_stock_threshold'],
                'is_active' => $data['is_active'],
                'is_featured' => $data['is_featured'],
            ]);

            $position = 0;

            if ($request->hasFile('main_image')) {
                $product->images()->create([
                    'path' => $request->file('main_image')->store('products', 'public'),
                    'is_primary' => true,
                    'position' => $position++,
                ]);
            }

            foreach ($request->file('images', []) as $image) {
                $product->images()->create([
                    'path' => $image->store('products', 'public'),
                    'is_primary' => false,
                    'position' => $position++,
                ]);
            }

            $this->ensurePrimaryImage($product);

            if ((int) $data['initial_stock'] > 0) {
                $stock->record(
                    $product,
                    StockMovement::DIRECTION_IN,
                    StockMovement::REASON_INITIAL,
                    (int) $data['initial_stock'],
                    [
                        'unit_cost' => $data['cost_price'] ?? null,
                        'reference' => 'Stock initial',
                    ]
                );
            }
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Produit créé avec son stock initial.');
    }

    public function edit(Product $product): View
    {
        $product->load('images');

        return view('admin.products.form', [
            'product' => $product,
            'categories' => $this->categoryOptions(),
            'brands' => $this->brandOptions(),
            'action' => route('admin.products.update', $product),
            'method' => 'PUT',
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request, $product) {
            // Le stock ne se modifie pas ici : passer par un ajustement tracé.
            $product->update([
                'category_id' => $data['category_id'],
                'brand_id' => $data['brand_id'] ?? null,
                'name' => $data['name'],
                'slug' => $data['slug'],
                'sku' => $data['sku'],
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'compare_price' => $data['compare_price'] ?? null,
                'cost_price' => $data['cost_price'] ?? null,
                'low_stock_threshold' => $data['low_stock_threshold'],
                'is_active' => $data['is_active'],
                'is_featured' => $data['is_featured'],
            ]);

            $removeIds = collect($data['remove_images'] ?? [])->map(fn ($id) => (int) $id)->all();
            if ($removeIds !== []) {
                $images = $product->images()->whereIn('id', $removeIds)->get();
                foreach ($images as $image) {
                    $this->deleteStoredFile($image->path);
                    $image->delete();
                }
            }

            $position = (int) $product->images()->max('position');

            if ($request->hasFile('main_image')) {
                $path = $request->file('main_image')->store('products', 'public');
                $primary = $product->images()->where('is_primary', true)->first();

                if ($primary) {
                    $this->deleteStoredFile($primary->path);
                    $primary->update(['path' => $path]);
                } else {
                    $product->images()->create([
                        'path' => $path,
                        'is_primary' => true,
                        'position' => ++$position,
                    ]);
                }
            }

            foreach ($request->file('images', []) as $image) {
                $product->images()->create([
                    'path' => $image->store('products', 'public'),
                    'is_primary' => false,
                    'position' => ++$position,
                ]);
            }

            $this->ensurePrimaryImage($product);
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Produit mis à jour.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->load('images');

        DB::transaction(function () use ($product) {
            foreach ($product->images as $image) {
                $this->deleteStoredFile($image->path);
            }

            $product->delete();
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Produit retiré du catalogue.');
    }

    private function ensurePrimaryImage(Product $product): void
    {
        $images = $product->images()->orderByDesc('is_primary')->orderBy('position')->get();

        if ($images->isEmpty()) {
            return;
        }

        if ($images->where('is_primary', true)->count() === 1) {
            return;
        }

        $product->images()->update(['is_primary' => false]);
        $images->first()->update(['is_primary' => true]);
    }

    private function deleteStoredFile(?string $path): void
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return;
        }

        if (str_starts_with($path, 'storage/') || str_starts_with($path, 'images/') || str_starts_with($path, 'admin-assets/')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Category>
     */
    private function categoryOptions()
    {
        return Category::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Brand>
     */
    private function brandOptions()
    {
        return Brand::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }
}
