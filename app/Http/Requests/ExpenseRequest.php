<?php

namespace App\Http\Requests;

use App\Models\Expense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'expense_date' => 'required|date|before_or_equal:today',
            'category' => ['required', Rule::in(Expense::CATEGORIES)],
            'amount' => 'required|numeric|min:0.01|max:99999999.99',
            'note' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'expense_date.required' => 'Choose the date of the expense.',
            'expense_date.date' => 'Enter a valid date.',
            'expense_date.before_or_equal' => 'The date cannot be in the future.',
            'category.required' => 'Choose a category.',
            'category.in' => 'Choose one of the listed categories.',
            'amount.required' => 'Enter the amount.',
            'amount.numeric' => 'Amount must be a number, for example 15000.',
            'amount.min' => 'Amount must be more than zero.',
            'note.max' => 'Note must be 255 characters or fewer.',
        ];
    }
}