<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StockInTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $qty = 5): Product
    {
        return Product::create([
            'sku' => 'RHV-WK-01-BLK-S',
            'name' => 'Crewneck',
            'unit_price' => 6500,
            'quantity' => $qty,
        ]);
    }

    public function test_stock_in_adds_quantity(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->makeProduct(5);

        $this->postJson("/api/products/{$product->id}/stock-in", ['quantity' => 4])
            ->assertCreated()
            ->assertJsonPath('product.quantity', 9);

        $this->assertSame(9, $product->fresh()->quantity);
    }

    public function test_movement_is_saved_with_date_user_and_note(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $product = $this->makeProduct(5);

        $this->postJson("/api/products/{$product->id}/stock-in", [
            'quantity' => 4, 'reason' => 'Delivery', 'note' => 'Supplier ABC',
        ])->assertCreated();

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id, 'user_id' => $user->id,
            'type' => 'in', 'quantity' => 4, 'note' => 'Supplier ABC',
        ]);

        $this->getJson("/api/products/{$product->id}/movements")
            ->assertOk()
            ->assertJsonPath('0.type', 'in')
            ->assertJsonPath('0.note', 'Supplier ABC')
            ->assertJsonPath('0.user.name', $user->name);
    }

    public function test_invalid_quantities_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->makeProduct(5);

        foreach ([0, -1, 2.5, 'abc', null] as $bad) {
            $this->postJson("/api/products/{$product->id}/stock-in", ['quantity' => $bad])
                ->assertStatus(422)
                ->assertJsonValidationErrors('quantity');
        }

        $this->assertSame(5, $product->fresh()->quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_unknown_product_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products/999/stock-in', ['quantity' => 1])->assertNotFound();
    }

    public function test_guest_cannot_record_stock_in(): void
    {
        $product = $this->makeProduct(5);

        $this->postJson("/api/products/{$product->id}/stock-in", ['quantity' => 1])->assertUnauthorized();
    }

    public function test_opening_quantity_is_recorded_as_a_movement(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products', [
            'sku' => 'RHV-WK-01-BLK-S', 'name' => 'Crewneck', 'unit_price' => 6500, 'quantity' => 5,
        ])->assertCreated();

        $this->assertDatabaseHas('stock_movements', [
            'type' => 'in', 'quantity' => 5, 'reason' => 'Opening stock',
        ]);
    }

    public function test_no_opening_movement_when_quantity_is_zero(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products', [
            'sku' => 'RHV-WK-01-BLK-S', 'name' => 'Crewneck', 'unit_price' => 6500,
        ])->assertCreated();

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_quantity_always_matches_movements(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $id = $this->postJson('/api/products', [
            'sku' => 'RHV-WK-01-BLK-S', 'name' => 'Crewneck', 'unit_price' => 6500, 'quantity' => 5,
        ])->json('id');

        $this->postJson("/api/products/{$id}/stock-in", ['quantity' => 3])->assertCreated();
        $this->postJson("/api/products/{$id}/stock-out", ['quantity' => 2])->assertCreated();

        $in = StockMovement::where('type', 'in')->sum('quantity');
        $out = StockMovement::where('type', 'out')->sum('quantity');

        $this->assertSame(6, Product::find($id)->quantity);
        $this->assertSame(6, (int) ($in - $out));
    }

    public function test_five_plus_twenty_received_becomes_twenty_five(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->makeProduct(5);

        $this->postJson("/api/products/{$product->id}/stock-in", ['quantity' => 20])
            ->assertCreated()
            ->assertJsonPath('product.quantity', 25);
    }

    public function test_chosen_date_is_saved_on_the_movement(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->makeProduct(5);

        $this->postJson("/api/products/{$product->id}/stock-in", [
            'quantity' => 2, 'occurred_at' => '2026-11-10',
        ])->assertCreated();

        $this->assertSame('2026-11-10', StockMovement::first()->occurred_at->format('Y-m-d'));
    }

    public function test_future_date_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->makeProduct(5);

        $this->postJson("/api/products/{$product->id}/stock-in", [
            'quantity' => 2, 'occurred_at' => '2999-01-01',
        ])->assertStatus(422)->assertJsonValidationErrors('occurred_at');

        $this->assertSame(5, $product->fresh()->quantity);
    }}
