<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index()
    {
        return response()->json(Product::with('category:id,name')->orderBy('name')->get());
    }

    public function store(ProductRequest $request)
    {
        $product = DB::transaction(function () use ($request) {
            $product = Product::create($request->validated());

            if ($product->quantity > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'type' => 'in',
                    'quantity' => $product->quantity,
                    'reason' => 'Opening stock',
                    'occurred_at' => now(),
                ]);
            }

            return $product;
        });

        return response()->json($product->fresh(), 201);
    }

    public function show(Product $product)
    {
        return response()->json($product);
    }

    public function update(ProductRequest $request, Product $product)
    {
        $product->update($request->safe()->except('quantity'));

        return response()->json($product->fresh());
    }

    public function destroy(Product $product)
    {
        DB::transaction(function () use ($product) {
            $product->movements()->delete();
            $product->delete();
        });

        return response()->noContent();
    }
}