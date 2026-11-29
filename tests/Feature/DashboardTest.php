<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($this->admin);
    }

    private function product(string $sku, int $quantity, int $reorder): Product
    {
        return Product::create([
            'sku' => $sku, 'name' => 'Test ' . $sku,
            'unit_price' => 6500, 'cost_price' => 2000, 'quantity' => $quantity, 'reorder_level' => $reorder,
        ]);
    }

    public function test_it_counts_products_units_stock_value_and_low_and_out_of_stock_items(): void
    {
        $this->product('RHV-A', 10, 2);   // healthy
        $this->product('RHV-B', 2, 2);    // low
        $this->product('RHV-C', 0, 0);    // out

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('stock.products', 3)
            ->assertJsonPath('stock.units_in_stock', 12)
            ->assertJsonPath('stock.stock_value', 78000)   // 12 units at 6,500
            ->assertJsonPath('stock.low_stock_count', 1)
            ->assertJsonPath('stock.out_of_stock_count', 1);
    }

    public function test_the_restock_list_has_only_low_or_out_items_with_the_lowest_first(): void
    {
        $this->product('RHV-A', 10, 2);
        $this->product('RHV-B', 2, 2);
        $this->product('RHV-C', 0, 0);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonCount(2, 'low_stock')
            ->assertJsonPath('low_stock.0.sku', 'RHV-C')
            ->assertJsonPath('low_stock.1.sku', 'RHV-B');
    }

    public function test_the_figures_change_straight_after_a_stock_movement(): void
    {
        $a = $this->product('RHV-A', 10, 2);
        $this->product('RHV-B', 2, 2);
        $this->product('RHV-C', 0, 0);

        $this->postJson('/api/stock-out/batch', [
            'reason' => 'Damaged',
            'items' => [['product_id' => $a->id, 'quantity' => 8]],
        ])->assertCreated();

        // A drops from 10 to 2, so it is now low as well
        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('stock.units_in_stock', 4)
            ->assertJsonPath('stock.stock_value', 26000)
            ->assertJsonPath('stock.low_stock_count', 2)
            ->assertJsonPath('stock.out_of_stock_count', 1)
            ->assertJsonPath('recent_movements.0.quantity', 8);
    }

    public function test_it_shows_the_eight_latest_movements_newest_first(): void
    {
        $product = $this->product('RHV-A', 100, 0);

        foreach (range(1, 10) as $day) {
            StockMovement::create([
                'product_id' => $product->id, 'user_id' => $this->admin->id, 'type' => 'in',
                'quantity' => $day, 'occurred_at' => sprintf('2026-11-%02d 10:00:00', $day),
            ]);
        }

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonCount(8, 'recent_movements')
            ->assertJsonPath('recent_movements.0.quantity', 10)
            ->assertJsonPath('recent_movements.7.quantity', 3);
    }

    public function test_admin_sees_this_months_sales_expenses_and_net_profit(): void
    {
        $product = $this->product('RHV-A', 100, 0);
        StockMovement::create([
            'product_id' => $product->id, 'user_id' => $this->admin->id, 'type' => 'out',
            'quantity' => 2, 'reason' => 'Sale', 'sale_price' => 5000, 'cost_price' => 2000,
            'occurred_at' => now(),
        ]);
        Expense::create(['expense_date' => now()->toDateString(), 'category' => 'Rent', 'amount' => 1000]);

        // sales 10,000 - cost 4,000 - expenses 1,000 = net 5,000
        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('finance.sales', 10000)
            ->assertJsonPath('finance.expenses', 1000)
            ->assertJsonPath('finance.net_profit', 5000);
    }

    public function test_staff_get_the_stock_summary_but_no_money_figures(): void
    {
        $this->product('RHV-A', 10, 2);
        Sanctum::actingAs(User::factory()->create(['role' => 'staff']));

        $response = $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('stock.products', 1)
            ->assertJsonPath('finance', null);

        $this->assertStringNotContainsString('cost_price', $response->getContent());
    }

    public function test_guest_cannot_open_the_dashboard(): void
    {
        $this->app['auth']->forgetGuards();
        $this->refreshApplication();

        $this->getJson('/api/dashboard')->assertUnauthorized();
    }
}