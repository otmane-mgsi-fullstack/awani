<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Brand\StoreBrandRequest;
use App\Http\Requests\Admin\Brand\UpdateBrandRequest;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
            'products' => Product::query()->whereNotNull('brand_id')->count(),
        ];

        return view('admin.brands.index', compact('brands', 'stats', 'q', 'status'));
    }

    public function create(): View
    {
        return view('admin.brands.form', [
            'brand' => new Brand(['is_active' => true]),
            'action' => route('admin.brands.store'),
            'method' => 'POST',
        ]);
    }

    public function store(StoreBrandRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('brands', 'public');
        }

        Brand::create($data);

        return redirect()->route('admin.brands.index')
            ->with('success', 'Marque créée.');
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.form', [
            'brand' => $brand,
            'action' => route('admin.brands.update', $brand),
            'method' => 'PUT',
        ]);
    }

    public function update(UpdateBrandRequest $request, Brand $brand): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $this->deleteStoredFile($brand->logo);
            $data['logo'] = $request->file('logo')->store('brands', 'public');
        } else {
            unset($data['logo']);
        }

        $brand->update($data);

        return redirect()->route('admin.brands.index')
            ->with('success', 'Marque mise à jour.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $this->deleteStoredFile($brand->logo);
        $brand->delete();

        return redirect()->route('admin.brands.index')
            ->with('success', 'Marque supprimée.');
    }

    private function deleteStoredFile(?string $path): void
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return;
        }

        if (str_starts_with($path, 'storage/') || str_starts_with($path, 'images/')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
