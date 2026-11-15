<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;

class ProductController extends Controller
{
    public function index()
{
    return response()->json(Product::with('category:id,name')->orderBy('name')->get());
}
    public function store(ProductRequest $request)
    {
        $product = Product::create($request->validated());

        return response()->json($product->fresh(), 201);
    }
}
