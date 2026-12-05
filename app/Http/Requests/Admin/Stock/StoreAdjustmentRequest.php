<?php

namespace App\Http\Requests\Admin\Stock;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'direction' => ['required', 'in:in,out'],
            'reason' => ['required', 'in:adjustment,damage,loss,return'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'occurred_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $data = $validator->validated();

            if (($data['direction'] ?? null) !== StockMovement::DIRECTION_OUT || ! isset($data['product_id'], $data['quantity'])) {
                return;
            }

            $product = Product::query()->find($data['product_id']);

            if ($product && (int) $data['quantity'] > $product->stock_quantity) {
                $validator->errors()->add(
                    'quantity',
                    'La sortie dépasse le stock disponible ('.$product->stock_quantity.' unité(s)).'
                );
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'Merci de choisir un produit.',
            'product_id.exists' => 'Le produit sélectionné n’existe pas.',
            'direction.required' => 'Merci d’indiquer le sens du mouvement.',
            'reason.required' => 'Merci d’indiquer le motif.',
            'quantity.required' => 'Merci d’indiquer la quantité.',
            'quantity.min' => 'La quantité minimale est 1.',
            'unit_cost.numeric' => 'Le coût unitaire doit être un nombre.',
            'occurred_at.date' => 'La date du mouvement est invalide.',
        ];
    }
}
