<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductCostTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        return Product::create([
            'sku' => 'RHV-WK-01-BLK-S', 'name' => 'Test',
            'unit_price' => 6500, 'cost_price' => 4200, 'quantity' => 5, 'reorder_level' => 0,
        ]);
    }

    public function test_admin_sees_cost_price(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $p = $this->product();

        $this->getJson("/api/products/{$p->id}")
            ->assertOk()->assertJsonPath('cost_price', '4200.00');
        $this->getJson('/api/products')
            ->assertOk()->assertJsonPath('0.cost_price', '4200.00');
    }

    public function test_staff_never_receives_cost_price(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'staff']));
        $p = $this->product();

        $this->getJson("/api/products/{$p->id}")
            ->assertOk()->assertJsonMissingPath('cost_price');
        $this->getJson('/api/products')
            ->assertOk()->assertJsonMissingPath('0.cost_price');
    }

    public function test_admin_can_save_cost_price(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/products', [
            'sku' => 'RHV-WK-02-ETH-M', 'name' => 'New',
            'unit_price' => 6500, 'cost_price' => 3900,
        ])->assertCreated();

        $this->assertDatabaseHas('products', ['sku' => 'RHV-WK-02-ETH-M', 'cost_price' => 3900]);
    }

    public function test_staff_cannot_change_cost_price(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'staff']));
        $p = $this->product();

        $this->putJson("/api/products/{$p->id}", [
            'sku' => $p->sku, 'name' => 'Renamed',
            'unit_price' => 6500, 'cost_price' => 1,
        ])->assertOk();

        $this->assertDatabaseHas('products', ['id' => $p->id, 'name' => 'Renamed', 'cost_price' => 4200]);
    }

    public function test_cost_price_must_be_a_non_negative_number(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        foreach (['abc', -5] as $bad) {
            $this->postJson('/api/products', [
                'sku' => 'RHV-WK-02-ETH-M', 'name' => 'New',
                'unit_price' => 6500, 'cost_price' => $bad,
            ])->assertStatus(422)->assertJsonValidationErrors('cost_price');
        }
    }

    public function test_first_registered_user_is_admin_and_the_next_is_staff(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Owner', 'email' => 'owner@rheve.test', 'password' => 'password123',
        ])->assertCreated();
        $this->postJson('/api/register', [
            'name' => 'Helper', 'email' => 'helper@rheve.test', 'password' => 'password123',
        ])->assertCreated();

        $this->assertSame('admin', User::where('email', 'owner@rheve.test')->value('role'));
        $this->assertSame('staff', User::where('email', 'helper@rheve.test')->value('role'));
    }

    public function test_role_cannot_be_chosen_when_registering(): void
    {
        User::factory()->create();

        $this->postJson('/api/register', [
            'name' => 'Sneaky', 'email' => 's@rheve.test', 'password' => 'password123', 'role' => 'admin',
        ])->assertCreated();

        $this->assertSame('staff', User::where('email', 's@rheve.test')->value('role'));
    }
}