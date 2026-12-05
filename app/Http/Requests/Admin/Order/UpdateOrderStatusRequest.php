<?php

namespace App\Http\Requests\Admin\Order;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderStatusRequest extends FormRequest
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
            'status' => [
                'required',
                'in:pending,confirmed,shipped,delivered,cancelled,returned',
            ],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Merci de choisir un statut.',
            'status.in' => 'Ce statut n’est pas valide.',
            'admin_notes.max' => 'La note interne ne peut pas dépasser 1000 caractères.',
        ];
    }
}
