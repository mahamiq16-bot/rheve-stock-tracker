<?php

namespace Tests\Unit;

use App\Models\Expense;
use App\Models\FundContribution;
use App\Models\LaunchFund;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ProfitLossCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfitLossCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'admin']);
        $this->product = Product::create([
            'sku' => 'RHV-WK-01-BLK-S', 'name' => 'Test',
            'unit_price' => 6500, 'cost_price' => 2000, 'quantity' => 1000, 'reorder_level' => 0,
        ]);
    }

    private function movement(array $override = []): StockMovement
    {
        return StockMovement::create(array_merge([
            'product_id' => $this->product->id,
            'user_id' => $this->user->id,
            'type' => 'out',
            'quantity' => 1,
            'reason' => 'Sale',
            'sale_price' => 6500,
            'cost_price' => 2000,
            'occurred_at' => '2026-11-10 10:00:00',
        ], $override));
    }

    private function sale(int $quantity, ?float $price, ?float $cost, string $when = '2026-11-10 10:00:00'): StockMovement
    {
        return $this->movement([
            'quantity' => $quantity, 'sale_price' => $price, 'cost_price' => $cost, 'occurred_at' => $when,
        ]);
    }

    private function expense(string $category, float $amount, string $date = '2026-11-12'): Expense
    {
        return Expense::create(['expense_date' => $date, 'category' => $category, 'amount' => $amount]);
    }

    private function launch(int $percent): LaunchFund
    {
        return LaunchFund::create(['name' => 'Winter launch', 'target_amount' => 500000, 'set_aside_percent' => $percent]);
    }

    private function calc(string $month = '2026-11'): array
    {
        return (new ProfitLossCalculator())->forMonth($month);
    }

    // ---- sales revenue ----

    public function test_revenue_adds_up_quantity_times_sale_price(): void
    {
        $this->sale(2, 6500, 4200);
        $this->sale(1, 5900, 4200);

        $result = $this->calc();

        $this->assertEquals(18900, $result['revenue']);
        $this->assertSame(3, $result['units_sold']);
        $this->assertSame(2, $result['sales_lines']);
    }

    public function test_only_stock_outs_with_reason_sale_count(): void
    {
        $this->sale(1, 6500, 2000);
        $this->movement(['reason' => 'Damaged', 'sale_price' => null, 'cost_price' => null]);
        $this->movement(['type' => 'in', 'reason' => null, 'sale_price' => null, 'cost_price' => null]);

        $result = $this->calc();

        $this->assertEquals(6500, $result['revenue']);
        $this->assertSame(1, $result['units_sold']);
    }

    // ---- cost of goods and gross profit ----

    public function test_cost_of_goods_uses_the_cost_saved_at_the_time_of_the_sale(): void
    {
        $this->sale(2, 6500, 4200);
        $this->product->update(['cost_price' => 9999]);

        $this->assertEquals(8400, $this->calc()['cost_of_goods']);
    }

    public function test_gross_profit_is_revenue_minus_cost_of_goods(): void
    {
        $this->sale(2, 5000, 2000);

        $result = $this->calc();

        $this->assertEquals(10000, $result['revenue']);
        $this->assertEquals(4000, $result['cost_of_goods']);
        $this->assertEquals(6000, $result['gross_profit']);
    }

    public function test_gross_margin_is_a_percentage_of_revenue_and_empty_when_there_are_no_sales(): void
    {
        $this->sale(2, 5000, 2000);

        $this->assertEquals(60.0, $this->calc()['gross_margin_percent']);
        $this->assertNull($this->calc('2026-09')['gross_margin_percent']);
    }

    public function test_amounts_are_rounded_to_two_decimal_places(): void
    {
        $this->sale(3, 99.99, 10.01);

        $result = $this->calc();

        $this->assertEquals(299.97, $result['revenue']);
        $this->assertEquals(30.03, $result['cost_of_goods']);
        $this->assertEquals(269.94, $result['gross_profit']);
    }

    // ---- expenses and net profit ----

    public function test_expenses_are_totalled_and_split_by_category(): void
    {
        $this->expense('Rent', 15000);
        $this->expense('Rent', 500);
        $this->expense('Marketing', 2500);

        $result = $this->calc();

        $this->assertEquals(18000, $result['expenses_total']);
        $this->assertEquals(15500, $result['expenses_by_category']['Rent']);
        $this->assertEquals(2500, $result['expenses_by_category']['Marketing']);
    }

    public function test_net_profit_is_gross_profit_minus_expenses(): void
    {
        $this->sale(2, 5000, 2000);
        $this->expense('Rent', 1000);

        $this->assertEquals(5000, $this->calc()['net_profit']);
    }

    // ---- a loss and an empty month ----

    public function test_a_month_with_a_loss_has_a_negative_net_profit_and_no_set_aside_suggestion(): void
    {
        $this->launch(20);
        $this->sale(1, 5000, 4200);
        $this->expense('Rent', 15000);

        $result = $this->calc();

        $this->assertEquals(800, $result['gross_profit']);
        $this->assertEquals(-14200, $result['net_profit']);
        $this->assertEquals(0, $result['set_aside_suggested']);
    }

    public function test_a_month_with_expenses_but_no_sales_is_a_loss(): void
    {
        $this->expense('Rent', 3000);

        $result = $this->calc();

        $this->assertEquals(0, $result['revenue']);
        $this->assertEquals(-3000, $result['net_profit']);
    }

    public function test_a_month_with_no_sales_and_no_expenses_is_all_zero(): void
    {
        $result = $this->calc('2026-09');

        $this->assertEquals(0, $result['revenue']);
        $this->assertEquals(0, $result['cost_of_goods']);
        $this->assertEquals(0, $result['gross_profit']);
        $this->assertEquals(0, $result['expenses_total']);
        $this->assertEquals(0, $result['net_profit']);
        $this->assertSame(0, $result['units_sold']);
        $this->assertSame(0, $result['sales_lines']);
    }

    // ---- launch set-aside ----

    public function test_set_aside_suggestion_is_a_percentage_of_net_profit_rounded_to_two_places(): void
    {
        $this->launch(15);
        $this->sale(1, 3333, 0);

        $result = $this->calc();

        $this->assertEquals(3333, $result['net_profit']);
        $this->assertSame(15, $result['set_aside_percent']);
        $this->assertEquals(499.95, $result['set_aside_suggested']);
    }

    public function test_no_set_aside_is_suggested_until_a_launch_is_set_up(): void
    {
        $this->sale(1, 5000, 2000);

        $result = $this->calc();

        $this->assertFalse($result['launch_set']);
        $this->assertSame(0, $result['set_aside_percent']);
        $this->assertEquals(0, $result['set_aside_suggested']);
    }

    public function test_net_after_set_aside_only_changes_when_an_amount_is_recorded(): void
    {
        $this->launch(20);
        $this->sale(2, 5000, 2000);
        $this->expense('Rent', 1000);

        // net profit is 5,000 and the suggestion is 1,000, but nothing is recorded yet
        $before = $this->calc();
        $this->assertEquals(1000, $before['set_aside_suggested']);
        $this->assertEquals(0, $before['set_aside_recorded']);
        $this->assertEquals(5000, $before['net_after_set_aside']);

        FundContribution::create(['month' => '2026-11', 'amount' => 800]);

        $after = $this->calc();
        $this->assertEquals(800, $after['set_aside_recorded']);
        $this->assertEquals(4200, $after['net_after_set_aside']);
    }

    // ---- months, edges and warnings ----

    public function test_the_first_and_last_moments_of_a_month_count_and_neighbouring_months_do_not(): void
    {
        $this->sale(1, 100, 0, '2026-11-01 00:00:00');
        $this->sale(1, 200, 0, '2026-11-30 23:59:59');
        $this->sale(1, 400, 0, '2026-10-31 23:59:59');
        $this->sale(1, 800, 0, '2026-12-01 00:00:00');
        $this->expense('Rent', 50, '2026-11-30');
        $this->expense('Rent', 9999, '2026-12-01');

        $result = $this->calc();

        $this->assertEquals(300, $result['revenue']);
        $this->assertEquals(50, $result['expenses_total']);
    }

    public function test_sales_without_a_cost_or_without_a_price_are_flagged(): void
    {
        $this->sale(1, 6500, null);
        $this->sale(1, null, null);

        $result = $this->calc();

        $this->assertSame(1, $result['missing_cost_lines']);
        $this->assertSame(1, $result['unpriced_sale_lines']);
        $this->assertEquals(6500, $result['revenue']);
    }
}