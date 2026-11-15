<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockOutRequest;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    public function index(Product $product)
    {
        return response()->json(
            $product->movements()->with('user:id,name')->latest('occurred_at')->latest('id')->get()
        );
    }

    public function stockOut(StockOutRequest $request, Product $product)
    {
        $movement = DB::transaction(function () use ($request, $product) {
            // lock the row so two stock-outs at once cannot both pass the check
            $locked = Product::whereKey($product->id)->lockForUpdate()->first();
            $qty = $request->integer('quantity');

            if ($qty > $locked->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$locked->quantity} in stock",
                ]);
            }

            $locked->decrement('quantity', $qty);

            return StockMovement::create([
                'product_id'  => $locked->id,
                'user_id'     => $request->user()->id,
                'type'        => 'out',
                'quantity'    => $qty,
                'reason'      => $request->input('reason'),
                'note'        => $request->input('note'),
                'occurred_at' => now(),
            ]);
        });

        return response()->json([
            'product'  => $product->fresh(),
            'movement' => $movement->load('user:id,name'),
        ], 201);
    }

    public function stockIn(\App\Http\Requests\StockInRequest $request, \App\Models\Product $product)
    {
        $result = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $product) {
            $locked = \App\Models\Product::lockForUpdate()->findOrFail($product->id);
            $qty = $request->integer('quantity');

            $locked->increment('quantity', $qty);

            $movement = \App\Models\StockMovement::create([
                'product_id' => $locked->id,
                'user_id' => $request->user()->id,
                'type' => 'in',
                'quantity' => $qty,
                'reason' => $request->input('reason'),
                'note' => $request->input('note'),
                'occurred_at' => $request->filled('occurred_at') ? \Illuminate\Support\Carbon::parse($request->input('occurred_at'))->setTimezone(config('app.timezone')) : now(),
            ]);

            return [$locked->fresh(), $movement->load('user:id,name')];
        });

        return response()->json(['product' => $result[0], 'movement' => $result[1]], 201);
    }}
