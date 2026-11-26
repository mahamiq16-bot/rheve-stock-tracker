<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfitLossTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($this->admin);

        $this->product = Product::create([
            'sku' => 'RHV-WK-01-BLK-S', 'name' => 'Test',
            'unit_price' => 6500, 'cost_price' => 4200, 'quantity' => 100, 'reorder_level' => 0,
        ]);
    }

    private function movement(array $override = []): StockMovement
    {
        return StockMovement::create(array_merge([
            'product_id' => $this->product->id,
            'user_id' => $this->admin->id,
            'type' => 'out',
            'quantity' => 1,
            'reason' => 'Sale',
            'sale_price' => 6500,
            'cost_price' => 4200,
            'occurred_at' => '2026-11-10 10:00:00',
        ], $override));
    }

    public function test_it_works_out_revenue_cost_gross_expenses_and_net_profit(): void
    {
        $this->movement(['quantity' => 2, 'sale_price' => 6500, 'cost_price' => 4200]);
        $this->movement(['quantity' => 1, 'sale_price' => 5900, 'cost_price' => 4200]);
        Expense::create(['expense_date' => '2026-11-12', 'category' => 'Marketing', 'amount' => 2500]);
        Expense::create(['expense_date' => '2026-11-20', 'category' => 'Rent', 'amount' => 500]);

        $this->getJson('/api/profit-loss?month=2026-11')
            ->assertOk()
            ->assertJsonPath('revenue', 18900)
            ->assertJsonPath('cost_of_goods', 12600)
            ->assertJsonPath('gross_profit', 6300)
            ->assertJsonPath('expenses_total', 3000)
            ->assertJsonPath('net_profit', 3300)
            ->assertJsonPath('units_sold', 3)
            ->assertJsonPath('expenses_by_category.Marketing', 2500);
    }

    public function test_only_sales_count_towards_revenue(): void
    {
        $this->movement(['quantity' => 1, 'sale_price' => 6500]);
        $this->movement(['reason' => 'Damaged', 'sale_price' => null, 'cost_price' => null]);
        $this->movement(['type' => 'in', 'reason' => null, 'sale_price' => null, 'cost_price' => null]);

        $this->getJson('/api/profit-loss?month=2026-11')
            ->assertOk()
            ->assertJsonPath('revenue', 6500)
            ->assertJsonPath('units_sold', 1);
    }

    public function test_other_months_are_left_out_and_an_empty_month_is_zero(): void
    {
        $this->movement(['occurred_at' => '2026-10-30 10:00:00']);
        Expense::create(['expense_date' => '2026-10-30', 'category' => 'Rent', 'amount' => 9000]);

        $this->getJson('/api/profit-loss?month=2026-11')
            ->assertOk()
            ->assertJsonPath('revenue', 0)
            ->assertJsonPath('expenses_total', 0)
            ->assertJsonPath('net_profit', 0)
            ->assertJsonPath('gross_margin_percent', null);
    }

    public function test_sales_without_a_cost_or_price_are_flagged(): void
    {
        $this->movement(['sale_price' => 6500, 'cost_price' => null]);
        $this->movement(['sale_price' => null, 'cost_price' => null]);

        $this->getJson('/api/profit-loss?month=2026-11')
            ->assertOk()
            ->assertJsonPath('missing_cost_lines', 1)
            ->assertJsonPath('unpriced_sale_lines', 1)
            ->assertJsonPath('revenue', 6500);
    }

    public function test_a_loss_shows_as_a_negative_net_profit(): void
    {
        $this->movement(['sale_price' => 5000, 'cost_price' => 4200]);
        Expense::create(['expense_date' => '2026-11-12', 'category' => 'Rent', 'amount' => 15000]);

        $this->getJson('/api/profit-loss?month=2026-11')
            ->assertOk()
            ->assertJsonPath('gross_profit', 800)
            ->assertJsonPath('net_profit', -14200);
    }

    public function test_staff_cannot_see_profit_and_loss(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'staff']));

        $this->getJson('/api/profit-loss')->assertForbidden();
    }

    public function test_guest_cannot_see_profit_and_loss(): void
    {
        $this->app['auth']->forgetGuards();
        $this->refreshApplication();

        $this->getJson('/api/profit-loss')->assertUnauthorized();
    }
}