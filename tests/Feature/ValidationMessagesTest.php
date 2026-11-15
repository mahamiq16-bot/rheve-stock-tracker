<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ValidationMessagesTest extends TestCase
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

    public function test_empty_product_form_shows_clear_messages(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products', [])
            ->assertStatus(422)
            ->assertJsonPath('errors.sku.0', 'Enter a SKU, for example RHV-WK-01-BLK-S.')
            ->assertJsonPath('errors.name.0', 'Enter the product name.')
            ->assertJsonPath('errors.unit_price.0', 'Enter the unit price, for example 6500.');
    }

    public function test_negative_numbers_have_clear_messages(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products', [
            'sku' => 'RHV-WK-01-BLK-S', 'name' => 'Crewneck',
            'unit_price' => -5, 'quantity' => -1, 'reorder_level' => -2,
        ])->assertStatus(422)
            ->assertJsonPath('errors.unit_price.0', 'Unit price cannot be negative.')
            ->assertJsonPath('errors.quantity.0', 'Quantity cannot be negative.')
            ->assertJsonPath('errors.reorder_level.0', 'Reorder level cannot be negative.');
    }

    public function test_text_in_a_number_field_has_a_clear_message(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products', [
            'sku' => 'RHV-WK-01-BLK-S', 'name' => 'Crewneck', 'unit_price' => 'abc',
        ])->assertStatus(422)
            ->assertJsonPath('errors.unit_price.0', 'Unit price must be a number, for example 6500.');
    }

    public function test_wrong_sku_format_has_a_clear_message(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products', [
            'sku' => 'ABC-123', 'name' => 'Crewneck', 'unit_price' => 6500,
        ])->assertStatus(422)
            ->assertJsonPath('errors.sku.0', 'SKU must look like RHV-WK-01-BLK-S.');
    }

    public function test_stock_forms_have_clear_messages(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->makeProduct();

        $this->postJson("/api/products/{$product->id}/stock-out", [])
            ->assertJsonPath('errors.quantity.0', 'Enter how many to take out.');
        $this->postJson("/api/products/{$product->id}/stock-out", ['quantity' => -1])
            ->assertJsonPath('errors.quantity.0', 'Quantity must be at least 1.');

        $this->postJson("/api/products/{$product->id}/stock-in", [])
            ->assertJsonPath('errors.quantity.0', 'Enter how many to add.');
        $this->postJson("/api/products/{$product->id}/stock-in", ['quantity' => 2.5])
            ->assertJsonPath('errors.quantity.0', 'Quantity must be a whole number.');
    }

    public function test_register_reports_every_empty_field(): void
    {
        $this->postJson('/api/register', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }
}