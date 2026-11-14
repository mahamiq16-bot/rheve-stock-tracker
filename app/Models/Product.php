<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'sku', 'name', 'category_id', 'supplier_id', 'unit', 'size',
        'colour', 'unit_price', 'quantity', 'reorder_level', 'photo_path',
    ];
}