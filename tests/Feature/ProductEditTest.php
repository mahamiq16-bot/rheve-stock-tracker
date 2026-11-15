<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductEditTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $o = []): Product
    {
        return Product::create(array_merge([
            'sku' => 'RHV-WK-01-BLK-S', 'name' => "L'MADELEINE CREWNECK",
            'unit_price' => 6500, 'quantity' => 10, 'reorder_level' => 3,
        ], $o));
    }

    private function payload(array $o = []): array
    {
        return array_merge([
            'sku' => 'RHV-WK-01-BLK-S', 'name' => "L'MADELEINE CREWNECK",
            'unit_price' => 7000, 'reorder_level' => 4,
        ], $o);
    }

    public function test_keeper_can_open_a_product(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product();

        $this->getJson("/api/products/{$p->id}")
            ->assertOk()
            ->assertJsonPath('sku', 'RHV-WK-01-BLK-S');
    }

    public function test_keeper_can_update_details_and_price(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product();

        $this->putJson("/api/products/{$p->id}", $this->payload(['name' => 'NEW NAME']))
            ->assertOk()
            ->assertJsonPath('name', 'NEW NAME');

        $this->assertDatabaseHas('products', ['id' => $p->id, 'name' => 'NEW NAME', 'unit_price' => 7000]);
    }

    public function test_product_can_keep_its_own_sku(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product();

        $this->putJson("/api/products/{$p->id}", $this->payload())->assertOk();
    }

    public function test_sku_of_another_product_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->product(['sku' => 'RHV-WK-01-BLK-M']);
        $p = $this->product();

        $this->putJson("/api/products/{$p->id}", $this->payload(['sku' => 'RHV-WK-01-BLK-M']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sku']);
    }

    public function test_wrong_sku_format_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product();

        $this->putJson("/api/products/{$p->id}", $this->payload(['sku' => 'ABC-123']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sku']);
    }

    public function test_negative_price_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product();

        $this->putJson("/api/products/{$p->id}", $this->payload(['unit_price' => -1]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['unit_price']);
    }

    public function test_editing_cannot_change_quantity(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $p = $this->product();

        $this->putJson("/api/products/{$p->id}", $this->payload(['quantity' => 999]))->assertOk();

        $this->assertDatabaseHas('products', ['id' => $p->id, 'quantity' => 10]);
    }

    public function test_unknown_product_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/products/9999', $this->payload())->assertStatus(404);
    }

    public function test_guest_cannot_edit(): void
    {
        $p = $this->product();

        $this->putJson("/api/products/{$p->id}", $this->payload())->assertStatus(401);
    }
}