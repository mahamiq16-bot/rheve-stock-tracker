<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SalePriceTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        return Product::create([
            'sku' => 'RHV-WK-01-BLK-S', 'name' => 'Test',
            'unit_price' => 6500, 'cost_price' => 4200, 'quantity' => 10, 'reorder_level' => 0,
        ]);
    }

    public function test_a_sale_saves_the_sale_price_and_the_cost_at_that_moment(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product();

        $this->postJson('/api/stock-out/batch', [
            'reason' => 'Sale',
            'items' => [['product_id' => $p->id, 'quantity' => 2, 'sale_price' => 5900]],
        ])->assertCreated();

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $p->id, 'type' => 'out', 'quantity' => 2,
            'sale_price' => 5900, 'cost_price' => 4200,
        ]);

        $p->update(['cost_price' => 5000]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $p->id, 'sale_price' => 5900, 'cost_price' => 4200,
        ]);
    }

    public function test_a_sale_needs_a_sale_price_and_nothing_is_saved_without_it(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product();

        $this->postJson('/api/stock-out/batch', [
            'reason' => 'Sale',
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.sale_price' => 'Enter the sale price.']);

        $this->assertDatabaseHas('products', ['id' => $p->id, 'quantity' => 10]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_sale_price_cannot_be_negative_or_text(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product();

        foreach ([-1, 'abc'] as $bad) {
            $this->postJson('/api/stock-out/batch', [
                'reason' => 'Sale',
                'items' => [['product_id' => $p->id, 'quantity' => 1, 'sale_price' => $bad]],
            ])->assertStatus(422)->assertJsonValidationErrors('items.0.sale_price');
        }

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_other_reasons_do_not_need_a_sale_price(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product();

        $this->postJson('/api/stock-out/batch', [
            'reason' => 'Damaged',
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $p->id, 'reason' => 'Damaged', 'sale_price' => null, 'cost_price' => null,
        ]);
    }

    public function test_only_admin_sees_the_cost_on_movement_history(): void
    {
        $p = $this->product();
        StockMovement::create([
            'product_id' => $p->id, 'user_id' => User::factory()->create()->id, 'type' => 'out',
            'quantity' => 1, 'reason' => 'Sale', 'sale_price' => 5900, 'cost_price' => 4200,
            'occurred_at' => now(),
        ]);

        Sanctum::actingAs(User::factory()->create(['role' => 'staff']));
        $this->getJson("/api/products/{$p->id}/movements")
            ->assertOk()->assertJsonMissingPath('0.cost_price');

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $res = $this->getJson("/api/products/{$p->id}/movements")->assertOk();
        $this->assertEquals(4200, $res->json('0.cost_price'));
    }
}