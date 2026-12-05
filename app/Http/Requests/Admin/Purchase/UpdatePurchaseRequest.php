<?php

namespace App\Http\Requests\Admin\Purchase;

use App\Models\StockPurchase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePurchaseRequest extends FormRequest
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
        /** @var StockPurchase $purchase */
        $purchase = $this->route('purchase');

        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'purchase_date' => ['required', 'date'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'invoice_number' => [
                'nullable', 'string', 'max:50',
                Rule::unique('invoices', 'invoice_number')->ignore($purchase->invoice_id),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'Merci de choisir un produit.',
            'product_id.exists' => 'Le produit sélectionné n’existe pas.',
            'quantity.required' => 'Merci d’indiquer la quantité achetée.',
            'quantity.min' => 'La quantité minimale est 1.',
            'purchase_price.required' => 'Merci d’indiquer le prix d’achat unitaire.',
            'selling_price.required' => 'Merci d’indiquer le prix de vente prévu.',
            'purchase_date.required' => 'Merci d’indiquer la date d’achat.',
            'invoice_number.unique' => 'Ce numéro de facture existe déjà.',
        ];
    }
}
