<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    public const CATEGORIES = [
        'Rent', 'Salaries', 'Marketing', 'Shipping', 'Packaging', 'Utilities', 'Other',
    ];

    protected $fillable = ['expense_date', 'category', 'amount', 'note', 'user_id'];

    protected $casts = [
        'expense_date' => 'date:Y-m-d',
        'amount' => 'decimal:2',
    ];
}