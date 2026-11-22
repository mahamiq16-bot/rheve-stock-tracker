<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id;

        return [
            'sku' => ['required', 'string', 'max:50',
                'regex:/^RHV-(MP|WP|MK|WK)-\d{2}-[A-Z]{3}-(\d{2}|S|M|L|XL)$/',
                Rule::unique('products', 'sku')->ignore($id)],
            'name'          => 'required|string|max:255',
            'category_id'   => 'nullable|exists:categories,id',
            'supplier_id'   => 'nullable|exists:suppliers,id',
            'unit'          => 'sometimes|string|max:20',
            'size'          => 'nullable|string|max:50',
            'colour'        => 'nullable|string|max:50',
            'unit_price'    => 'required|numeric|min:0',
            'cost_price'    => 'nullable|numeric|min:0',
            'quantity'      => 'sometimes|integer|min:0',
            'reorder_level' => 'sometimes|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'sku.required'           => 'Enter a SKU, for example RHV-WK-01-BLK-S.',
            'sku.max'                => 'SKU must be 50 characters or fewer.',
            'sku.regex'              => 'SKU must look like RHV-WK-01-BLK-S.',
            'sku.unique'             => 'A product with this SKU already exists.',
            'name.required'          => 'Enter the product name.',
            'name.max'               => 'Product name must be 255 characters or fewer.',
            'category_id.exists'     => 'Choose a category from the list.',
            'unit_price.required'    => 'Enter the unit price, for example 6500.',
            'unit_price.numeric'     => 'Unit price must be a number, for example 6500.',
            'unit_price.min'         => 'Unit price cannot be negative.',
            'cost_price.numeric'     => 'Cost price must be a number, for example 4200.',
            'cost_price.min'         => 'Cost price cannot be negative.',
            'quantity.integer'       => 'Quantity must be a whole number.',
            'quantity.min'           => 'Quantity cannot be negative.',
            'reorder_level.integer'  => 'Reorder level must be a whole number.',
            'reorder_level.min'      => 'Reorder level cannot be negative.',
        ];
    }
}