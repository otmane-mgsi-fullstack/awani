<?php

namespace App\Http\Requests\Admin\Product;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('slug') && $this->filled('name')) {
            $this->merge(['slug' => Str::slug($this->input('name'))]);
        }

        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'is_featured' => $this->boolean('is_featured'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'required', 'string', 'max:270',
                Rule::unique('products', 'slug')->whereNull('deleted_at'),
            ],
            'sku' => [
                'required', 'string', 'max:100',
                Rule::unique('products', 'sku')->whereNull('deleted_at'),
            ],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'compare_price' => ['nullable', 'numeric', 'min:0', 'gt:price'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'initial_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'main_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Merci d’indiquer le nom du produit.',
            'slug.unique' => 'Ce slug est déjà utilisé.',
            'sku.required' => 'Merci d’indiquer une référence SKU.',
            'sku.unique' => 'Cette référence SKU existe déjà.',
            'price.required' => 'Merci d’indiquer le prix de vente.',
            'compare_price.gt' => 'Le prix promotionnel doit être supérieur au prix de vente.',
            'initial_stock.required' => 'Merci d’indiquer le stock initial (0 si aucun).',
            'main_image.required' => 'Merci d’ajouter une image principale.',
            'main_image.image' => 'L’image principale doit être une image.',
            'main_image.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'main_image.max' => 'L’image principale ne doit pas dépasser 2 Mo.',
            'images.max' => 'Cinq images secondaires maximum (6 images au total).',
            'images.*.image' => 'Chaque fichier secondaire doit être une image.',
            'images.*.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'images.*.max' => 'Chaque image secondaire ne doit pas dépasser 2 Mo.',
        ];
    }
}
