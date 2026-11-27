<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\FundContribution;
use App\Models\LaunchFund;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LaunchFundTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($this->admin);
    }

    public function test_admin_can_set_the_launch_name_target_and_percentage(): void
    {
        $this->putJson('/api/launch-fund', [
            'name' => 'Winter launch', 'target_amount' => 500000, 'set_aside_percent' => 20,
        ])->assertOk()
            ->assertJsonPath('launch.name', 'Winter launch')
            ->assertJsonPath('launch.target_amount', 500000)
            ->assertJsonPath('launch.set_aside_percent', 20)
            ->assertJsonPath('remaining', 500000);

        $this->assertDatabaseCount('launch_funds', 1);

        // setting it again changes the same launch and does not add a second one
        $this->putJson('/api/launch-fund', [
            'name' => 'Spring launch', 'target_amount' => 300000, 'set_aside_percent' => 10,
        ])->assertOk();

        $this->assertDatabaseCount('launch_funds', 1);
        $this->assertDatabaseHas('launch_funds', ['name' => 'Spring launch']);
    }

    public function test_the_launch_needs_a_name_a_valid_target_and_a_percentage(): void
    {
        $this->putJson('/api/launch-fund', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'target_amount', 'set_aside_percent']);

        $this->putJson('/api/launch-fund', ['name' => 'X', 'target_amount' => 'abc', 'set_aside_percent' => 10])
            ->assertJsonValidationErrors(['target_amount']);
        $this->putJson('/api/launch-fund', ['name' => 'X', 'target_amount' => 0, 'set_aside_percent' => 10])
            ->assertJsonValidationErrors(['target_amount']);
        $this->putJson('/api/launch-fund', ['name' => 'X', 'target_amount' => 1000, 'set_aside_percent' => 101])
            ->assertJsonValidationErrors(['set_aside_percent']);
        $this->putJson('/api/launch-fund', ['name' => 'X', 'target_amount' => 1000, 'set_aside_percent' => -1])
            ->assertJsonValidationErrors(['set_aside_percent']);
    }

    public function test_recorded_amounts_add_up_to_saved_remaining_and_progress(): void
    {
        LaunchFund::create(['name' => 'Winter launch', 'target_amount' => 1000, 'set_aside_percent' => 10]);

        $this->postJson('/api/launch-fund/contributions', ['month' => '2026-10', 'amount' => 200])->assertOk();
        $this->postJson('/api/launch-fund/contributions', ['month' => '2026-11', 'amount' => 300])
            ->assertOk()
            ->assertJsonPath('saved_total', 500)
            ->assertJsonPath('remaining', 500)
            ->assertJsonPath('progress_percent', 50);

        // recording the same month again replaces it
        $this->postJson('/api/launch-fund/contributions', ['month' => '2026-11', 'amount' => 400])
            ->assertJsonPath('saved_total', 600);

        $this->assertDatabaseCount('fund_contributions', 2);
    }

    public function test_progress_stops_at_100_and_nothing_remains_once_the_target_is_passed(): void
    {
        LaunchFund::create(['name' => 'Winter launch', 'target_amount' => 1000, 'set_aside_percent' => 10]);

        $this->postJson('/api/launch-fund/contributions', ['month' => '2026-11', 'amount' => 1500])
            ->assertOk()
            ->assertJsonPath('progress_percent', 100)
            ->assertJsonPath('remaining', 0);
    }

    public function test_a_recorded_amount_must_be_a_positive_number(): void
    {
        $this->postJson('/api/launch-fund/contributions', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['month', 'amount']);
        $this->postJson('/api/launch-fund/contributions', ['month' => '2026-11', 'amount' => 0])
            ->assertJsonValidationErrors(['amount']);
        $this->postJson('/api/launch-fund/contributions', ['month' => '2026-11', 'amount' => 'abc'])
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_a_recorded_month_can_be_removed(): void
    {
        FundContribution::create(['month' => '2026-11', 'amount' => 300]);

        $this->deleteJson('/api/launch-fund/contributions/2026-11')
            ->assertOk()
            ->assertJsonPath('saved_total', 0);

        $this->assertDatabaseCount('fund_contributions', 0);
    }

    public function test_profit_and_loss_suggests_a_set_aside_and_shows_net_after_it(): void
    {
        $product = Product::create([
            'sku' => 'RHV-WK-01-BLK-S', 'name' => 'Test',
            'unit_price' => 6500, 'cost_price' => 2000, 'quantity' => 100, 'reorder_level' => 0,
        ]);
        StockMovement::create([
            'product_id' => $product->id, 'user_id' => $this->admin->id, 'type' => 'out',
            'quantity' => 2, 'reason' => 'Sale', 'sale_price' => 5000, 'cost_price' => 2000,
            'occurred_at' => '2026-11-10 10:00:00',
        ]);
        Expense::create(['expense_date' => '2026-11-12', 'category' => 'Rent', 'amount' => 1000]);
        LaunchFund::create(['name' => 'Winter launch', 'target_amount' => 500000, 'set_aside_percent' => 20]);
        FundContribution::create(['month' => '2026-11', 'amount' => 800]);

        // sales 10,000 - cost 4,000 = gross 6,000; less expenses 1,000 = net 5,000
        $this->getJson('/api/profit-loss?month=2026-11')
            ->assertOk()
            ->assertJsonPath('net_profit', 5000)
            ->assertJsonPath('launch_set', true)
            ->assertJsonPath('set_aside_percent', 20)
            ->assertJsonPath('set_aside_suggested', 1000)
            ->assertJsonPath('set_aside_recorded', 800)
            ->assertJsonPath('net_after_set_aside', 4200);
    }

    public function test_no_set_aside_is_suggested_in_a_month_with_a_loss(): void
    {
        Expense::create(['expense_date' => '2026-11-12', 'category' => 'Rent', 'amount' => 1000]);
        LaunchFund::create(['name' => 'Winter launch', 'target_amount' => 500000, 'set_aside_percent' => 20]);

        $this->getJson('/api/profit-loss?month=2026-11')
            ->assertOk()
            ->assertJsonPath('net_profit', -1000)
            ->assertJsonPath('set_aside_suggested', 0)
            ->assertJsonPath('net_after_set_aside', -1000);
    }

    public function test_staff_cannot_use_the_launch_fund(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'staff']));

        $this->getJson('/api/launch-fund')->assertForbidden();
        $this->putJson('/api/launch-fund', ['name' => 'X', 'target_amount' => 1000, 'set_aside_percent' => 10])
            ->assertForbidden();
        $this->postJson('/api/launch-fund/contributions', ['month' => '2026-11', 'amount' => 100])
            ->assertForbidden();
        $this->deleteJson('/api/launch-fund/contributions/2026-11')->assertForbidden();
    }

    public function test_guest_cannot_use_the_launch_fund(): void
    {
        $this->app['auth']->forgetGuards();
        $this->refreshApplication();

        $this->getJson('/api/launch-fund')->assertUnauthorized();
    }
}