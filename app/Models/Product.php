<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = [
        'sku', 'name', 'category_id', 'supplier_id', 'unit', 'size',
        'colour', 'unit_price', 'quantity', 'reorder_level', 'photo_path',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}