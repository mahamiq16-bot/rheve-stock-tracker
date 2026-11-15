<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductListTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_shows_sku_name_category_quantity_and_reorder_level(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $cat = Category::create(['name' => "Women's Knitwear"]);
        Product::create([
            'sku' => 'RHV-WK-01-BLK-S', 'name' => "L'MADELEINE CREWNECK",
            'category_id' => $cat->id, 'unit_price' => 6500,
            'quantity' => 10, 'reorder_level' => 3,
        ]);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.sku', 'RHV-WK-01-BLK-S')
            ->assertJsonPath('0.category.name', "Women's Knitwear")
            ->assertJsonPath('0.quantity', 10)
            ->assertJsonPath('0.reorder_level', 3);
    }

    public function test_products_are_sorted_by_name(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Product::create(['sku' => 'RHV-2', 'name' => 'Wool Scarf', 'unit_price' => 900]);
        Product::create(['sku' => 'RHV-1', 'name' => 'Cardigan', 'unit_price' => 3200]);

        $this->getJson('/api/products')->assertOk()->assertJsonPath('0.name', 'Cardigan');
    }

    public function test_empty_list_returns_empty_array(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/products')->assertOk()->assertExactJson([]);
    }

    public function test_guest_cannot_see_products(): void
    {
        $this->getJson('/api/products')->assertStatus(401);
    }
}