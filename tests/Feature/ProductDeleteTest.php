<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(): Product
    {
        return Product::create([
            'sku' => 'RHV-WK-01-BLK-S',
            'name' => 'Crewneck',
            'unit_price' => 6500,
            'quantity' => 5,
        ]);
    }

    public function test_user_can_delete_a_product(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->makeProduct();

        $this->deleteJson("/api/products/{$product->id}")->assertNoContent();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_deleted_product_is_not_in_the_list(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->makeProduct();

        $this->deleteJson("/api/products/{$product->id}")->assertNoContent();

        $this->getJson('/api/products')->assertOk()->assertJsonCount(0);
    }

    public function test_delete_also_removes_its_movement_history(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $product = $this->makeProduct();
        StockMovement::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'out',
            'quantity' => 1,
            'occurred_at' => now(),
        ]);

        $this->deleteJson("/api/products/{$product->id}")->assertNoContent();

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_unknown_product_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson('/api/products/999')->assertNotFound();
    }

    public function test_guest_cannot_delete(): void
    {
        $product = $this->makeProduct();

        $this->deleteJson("/api/products/{$product->id}")->assertUnauthorized();

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }
}