<?php

namespace App\Http\Requests\Admin\Stock;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var StockMovement $movement */
        $movement = $this->route('movement');

        return $movement->isEditable();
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
            /** @var StockMovement $movement */
            $movement = $this->route('movement');

            if (($data['direction'] ?? null) !== StockMovement::DIRECTION_OUT || ! isset($data['product_id'], $data['quantity'])) {
                return;
            }

            $product = Product::query()->find($data['product_id']);

            if (! $product) {
                return;
            }

            // On ne vérifie que l'augmentation de la sortie : le stock déjà
            // décrémenté par le mouvement reste disponible pour l'ancienne quantité.
            $oldWithdrawal = $movement->product_id === $product->id && $movement->isOut()
                ? $movement->quantity
                : 0;
            $available = $product->stock_quantity + $oldWithdrawal;

            if ((int) $data['quantity'] > $available) {
                $validator->errors()->add(
                    'quantity',
                    'La sortie dépasse le stock disponible ('.$available.' unité(s)).'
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
            'quantity.required' => 'Merci d’indiquer la quantité.',
            'quantity.min' => 'La quantité minimale est 1.',
        ];
    }
}
