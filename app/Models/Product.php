<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
        protected $fillable = [
        'sku', 'name', 'category_id', 'supplier_id', 'unit', 'size',
        'colour', 'unit_price', 'cost_price', 'quantity', 'reorder_level', 'photo_path',
    ];

    protected $hidden = ['cost_price'];
    
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockStatus(): string
    {
        if ($this->quantity <= 0) {
            return 'out';
        }

        if ($this->quantity <= $this->reorder_level) {
            return 'low';
        }

        return 'ok';
    }

    public function canTakeOut(int $amount): bool
    {
        return $amount >= 1 && $amount <= $this->quantity;
    }
}