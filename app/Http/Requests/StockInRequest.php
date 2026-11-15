<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantity'    => 'required|integer|min:1',
            'occurred_at' => 'nullable|date|before_or_equal:tomorrow',
            'reason'      => 'nullable|string|max:100',
            'note'        => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.required'           => 'Enter how many to add.',
            'quantity.integer'            => 'Quantity must be a whole number.',
            'quantity.min'                => 'Quantity must be at least 1.',
            'occurred_at.date'            => 'Enter a valid date.',
            'occurred_at.before_or_equal' => 'The date cannot be in the future.',
        ];
    }
}