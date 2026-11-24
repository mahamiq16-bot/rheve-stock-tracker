<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BatchStockOutTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $sku, int $qty): Product
    {
        return Product::create([
            'sku' => $sku, 'name' => 'Test ' . $sku,
            'unit_price' => 6500, 'quantity' => $qty, 'reorder_level' => 0,
        ]);
    }

    public function test_confirm_takes_out_every_row_in_one_go(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $a = $this->product('RHV-WK-01-BLK-S', 10);
        $b = $this->product('RHV-WK-01-BLK-M', 5);

        $this->postJson('/api/stock-out/batch', [
            'reason' => 'Sale',
            'items' => [
                ['product_id' => $a->id, 'quantity' => 2, 'sale_price' => 6500],
                ['product_id' => $b->id, 'quantity' => 1, 'sale_price' => 6500],
            ],
        ])->assertCreated();

        $this->assertDatabaseHas('products', ['id' => $a->id, 'quantity' => 8]);
        $this->assertDatabaseHas('products', ['id' => $b->id, 'quantity' => 4]);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $a->id, 'type' => 'out', 'quantity' => 2, 'reason' => 'Sale',
        ]);
    }

    public function test_nothing_is_saved_if_any_row_asks_for_too_much(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $a = $this->product('RHV-WK-01-BLK-S', 10);
        $b = $this->product('RHV-WK-01-BLK-M', 2);

        $this->postJson('/api/stock-out/batch', [
            'reason' => 'Sale',
            'items' => [
                ['product_id' => $a->id, 'quantity' => 3, 'sale_price' => 6500],
                ['product_id' => $b->id, 'quantity' => 5, 'sale_price' => 6500],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['items.1.quantity' => 'Only 2 in stock']);

        $this->assertDatabaseHas('products', ['id' => $a->id, 'quantity' => 10]);
        $this->assertDatabaseHas('products', ['id' => $b->id, 'quantity' => 2]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_a_valid_reason_is_required(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $a = $this->product('RHV-WK-01-BLK-S', 10);

        $this->postJson('/api/stock-out/batch', [
            'items' => [['product_id' => $a->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('reason');

        $this->postJson('/api/stock-out/batch', [
            'reason' => 'Gift',
            'items' => [['product_id' => $a->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('reason');

        $this->assertDatabaseHas('products', ['id' => $a->id, 'quantity' => 10]);
    }

    public function test_at_least_one_item_is_required(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/stock-out/batch', ['reason' => 'Sale', 'items' => []])
            ->assertStatus(422)->assertJsonValidationErrors('items');
    }

    public function test_quantity_must_be_a_whole_number_of_at_least_one(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $a = $this->product('RHV-WK-01-BLK-S', 10);

        foreach ([0, -1, 2.5, 'abc'] as $bad) {
            $this->postJson('/api/stock-out/batch', [
                'reason' => 'Sale',
                'items' => [['product_id' => $a->id, 'quantity' => $bad, 'sale_price' => 6500]],
            ])->assertStatus(422)->assertJsonValidationErrors('items.0.quantity');
        }

        $this->assertDatabaseHas('products', ['id' => $a->id, 'quantity' => 10]);
    }

    public function test_the_same_product_cannot_be_listed_twice(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $a = $this->product('RHV-WK-01-BLK-S', 10);

        $this->postJson('/api/stock-out/batch', [
            'reason' => 'Sale',
            'items' => [
                ['product_id' => $a->id, 'quantity' => 1, 'sale_price' => 6500],
                ['product_id' => $a->id, 'quantity' => 1, 'sale_price' => 6500],
            ],
        ])->assertStatus(422);

        $this->assertDatabaseHas('products', ['id' => $a->id, 'quantity' => 10]);
    }

    public function test_guest_cannot_take_stock_out(): void
    {
        $a = $this->product('RHV-WK-01-BLK-S', 10);

        $this->postJson('/api/stock-out/batch', [
            'reason' => 'Sale',
            'items' => [['product_id' => $a->id, 'quantity' => 1, 'sale_price' => 6500]],
        ])->assertStatus(401);
    }
}