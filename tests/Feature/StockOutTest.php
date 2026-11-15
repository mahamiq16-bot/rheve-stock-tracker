<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StockOutTest extends TestCase
{
    use RefreshDatabase;

    private function product(int $qty = 10): Product
    {
        return Product::create([
            'sku' => 'RHV-WK-01-BLK-S', 'name' => "L'MADELEINE CREWNECK",
            'unit_price' => 6500, 'quantity' => $qty, 'reorder_level' => 3,
        ]);
    }

    public function test_stock_out_takes_quantity_away(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product(10);

        $this->postJson("/api/products/{$p->id}/stock-out", ['quantity' => 3])
            ->assertCreated()
            ->assertJsonPath('product.quantity', 7);

        $this->assertDatabaseHas('products', ['id' => $p->id, 'quantity' => 7]);
    }

    public function test_cannot_take_out_more_than_in_stock(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product(7);

        $this->postJson("/api/products/{$p->id}/stock-out", ['quantity' => 8])
            ->assertStatus(422)
            ->assertJsonPath('errors.quantity.0', 'Only 7 in stock');

        $this->assertDatabaseHas('products', ['id' => $p->id, 'quantity' => 7]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_can_take_out_exactly_all_the_stock(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product(7);

        $this->postJson("/api/products/{$p->id}/stock-out", ['quantity' => 7])->assertCreated();

        $this->assertDatabaseHas('products', ['id' => $p->id, 'quantity' => 0]);
    }

    public function test_movement_is_saved_with_date_user_and_note(): void
    {
        $user = User::factory()->create(['name' => 'Keeper One']);
        Sanctum::actingAs($user);
        $p = $this->product(10);

        $this->postJson("/api/products/{$p->id}/stock-out", [
            'quantity' => 2, 'reason' => 'Sold', 'note' => 'Shop sale',
        ])->assertCreated();

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $p->id, 'user_id' => $user->id,
            'type' => 'out', 'quantity' => 2, 'note' => 'Shop sale',
        ]);

        $this->getJson("/api/products/{$p->id}/movements")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.user.name', 'Keeper One')
            ->assertJsonPath('0.note', 'Shop sale');
    }

    public function test_invalid_quantities_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product(10);

        foreach ([0, -1, 2.5, 'abc', null] as $bad) {
            $this->postJson("/api/products/{$p->id}/stock-out", ['quantity' => $bad])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['quantity']);
        }

        $this->assertDatabaseHas('products', ['id' => $p->id, 'quantity' => 10]);
    }

    public function test_unknown_product_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products/9999/stock-out', ['quantity' => 1])->assertStatus(404);
    }

    public function test_guest_cannot_record_stock_out(): void
    {
        $p = $this->product(10);

        $this->postJson("/api/products/{$p->id}/stock-out", ['quantity' => 1])->assertStatus(401);
    }
}