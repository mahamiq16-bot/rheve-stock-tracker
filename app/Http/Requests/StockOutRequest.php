<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantity' => 'required|integer|min:1',
            'reason'   => 'nullable|string|max:100',
            'note'     => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.required' => 'Enter how many to take out.',
            'quantity.integer'  => 'Quantity must be a whole number.',
            'quantity.min'      => 'Quantity must be at least 1.',
        ];
    }
}