<?php

namespace App\Http\Requests\Front;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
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
        /** @var Product $product */
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.$product->stock_quantity],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Merci d’indiquer votre nom.',
            'phone.required' => 'Merci d’indiquer votre téléphone.',
            'city.required' => 'Merci d’indiquer votre ville.',
            'address.required' => 'Merci d’indiquer votre adresse.',
            'quantity.required' => 'Merci d’indiquer la quantité souhaitée.',
            'quantity.integer' => 'La quantité doit être un nombre entier.',
            'quantity.min' => 'La quantité minimale est 1.',
            'quantity.max' => 'La quantité demandée dépasse le stock disponible.',
        ];
    }
}
