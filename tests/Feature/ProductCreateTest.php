<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductCreateTest extends TestCase
{
    use RefreshDatabase;

    private function valid(array $override = []): array
    {
        return array_merge([
            'sku' => 'RHV-WK-01-BLK-S',
            'name' => 'Wool Sweater',
            'unit_price' => 2500,
            'quantity' => 10,
            'reorder_level' => 3,
        ], $override);
    }

    public function test_keeper_can_add_a_product(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products', $this->valid())
            ->assertCreated()
            ->assertJsonPath('sku', 'RHV-WK-01-BLK-S');

        $this->assertDatabaseHas('products', ['sku' => 'RHV-WK-01-BLK-S', 'quantity' => 10]);
    }

    public function test_duplicate_sku_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Product::create(['sku' => 'RHV-WK-01-BLK-S', 'name' => 'Old', 'unit_price' => 100]);

        $this->postJson('/api/products', $this->valid())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sku']);

        $this->assertDatabaseCount('products', 1);
    }

    public function test_negative_quantity_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products', $this->valid(['quantity' => -5]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);
    }

    public function test_decimal_quantity_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products', $this->valid(['quantity' => 2.5]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);
    }

    public function test_missing_required_fields_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sku', 'name', 'unit_price']);
    }

    public function test_guest_cannot_add_a_product(): void
    {
        $this->postJson('/api/products', $this->valid())->assertStatus(401);
    }
}
