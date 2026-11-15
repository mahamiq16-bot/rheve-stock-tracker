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

    public function show(Product $product)
    {
        return response()->json($product->load('category:id,name'));
    }

    public function update(ProductRequest $request, Product $product)
    {
        // quantity changes only through stock movements, never through editing
        $product->update($request->safe()->except('quantity'));

        return response()->json($product->fresh()->load('category:id,name'));
    }

    public function destroy(Product $product)
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($product) {
            $product->movements()->delete();
            $product->delete();
        });

        return response()->noContent();
    }}
