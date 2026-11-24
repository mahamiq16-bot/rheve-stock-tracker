<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BatchStockOutController extends Controller
{
    public const REASONS = ['Sale', 'Damaged', 'Return to supplier', 'Other'];

    public function store(Request $request): JsonResponse
    {
        $isSale = $request->input('reason') === 'Sale';

        $data = $request->validate([
            'reason' => ['required', 'string', 'in:' . implode(',', self::REASONS)],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.sale_price' => [Rule::requiredIf($isSale), 'nullable', 'numeric', 'min:0'],
        ], [
            'reason.required' => 'Choose a reason.',
            'reason.in' => 'Choose a valid reason.',
            'items.required' => 'Add at least one item.',
            'items.min' => 'Add at least one item.',
            'items.*.product_id.exists' => 'No product with this SKU.',
            'items.*.product_id.distinct' => 'The same product is listed twice.',
            'items.*.quantity.required' => 'Enter how many to take out.',
            'items.*.quantity.integer' => 'Quantity must be a whole number.',
            'items.*.quantity.min' => 'Quantity must be at least 1.',
            'items.*.sale_price.required' => 'Enter the sale price.',
            'items.*.sale_price.numeric' => 'Sale price must be a number, for example 6500.',
            'items.*.sale_price.min' => 'Sale price cannot be negative.',
        ]);

        $userId = $request->user()->id;
        $ids = collect($data['items'])->pluck('product_id')->all();

        $updated = DB::transaction(function () use ($data, $userId, $ids, $isSale) {
            // lock all rows in a fixed order so two scans at once cannot both pass the check
            $locked = Product::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $errors = [];
            foreach ($data['items'] as $i => $item) {
                $product = $locked[$item['product_id']];
                if ($item['quantity'] > $product->quantity) {
                    $errors["items.$i.quantity"] = ["Only {$product->quantity} in stock"];
                }
            }

            if ($errors) {
                // nothing has been changed yet; the transaction ends without saving anything
                throw ValidationException::withMessages($errors);
            }

            foreach ($data['items'] as $item) {
                $product = $locked[$item['product_id']];
                $product->decrement('quantity', $item['quantity']);

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $userId,
                    'type' => 'out',
                    'quantity' => $item['quantity'],
                    'reason' => $data['reason'],
                    'note' => $data['note'] ?? null,
                    // the price and cost are copied now, so later changes to the product do not alter past profit
                    'sale_price' => $isSale ? $item['sale_price'] : null,
                    'cost_price' => $isSale ? $product->cost_price : null,
                    'occurred_at' => now(),
                ]);
            }

            return Product::whereIn('id', $ids)->get();
        });

        return response()->json([
            'message' => count($data['items']) . ' item(s) taken out.',
            'products' => $updated,
        ], 201);
    }
}