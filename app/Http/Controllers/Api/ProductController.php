<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category:id,name')->orderBy('name')->get();

        if ($request->user()->isAdmin()) {
            $products->each->makeVisible('cost_price');
        }

        return response()->json($products);
    }

    public function store(ProductRequest $request)
    {
        $data = $this->allowedData($request);

        $product = DB::transaction(function () use ($request, $data) {
            $product = Product::create($data);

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

        return response()->json($this->forUser($product->fresh(), $request), 201);
    }

    public function show(Request $request, Product $product)
    {
        return response()->json($this->forUser($product, $request));
    }

    public function update(ProductRequest $request, Product $product)
    {
        $data = $this->allowedData($request);
        unset($data['quantity']);

        $product->update($data);

        return response()->json($this->forUser($product->fresh(), $request));
    }

    public function destroy(Product $product)
    {
        DB::transaction(function () use ($product) {
            $product->movements()->delete();
            $product->delete();
        });

        return response()->noContent();
    }

    private function allowedData(ProductRequest $request): array
    {
        $data = $request->validated();

        if (! $request->user()->isAdmin()) {
            unset($data['cost_price']);
        }

        return $data;
    }

    private function forUser(Product $product, Request $request): Product
    {
        return $request->user()->isAdmin() ? $product->makeVisible('cost_price') : $product;
    }
}