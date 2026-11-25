<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);
        return $user;
    }

    private function staff(): User
    {
        $user = User::factory()->create(['role' => 'staff']);
        Sanctum::actingAs($user);
        return $user;
    }

    private function valid(array $override = []): array
    {
        return array_merge([
            'expense_date' => now()->toDateString(),
            'category' => 'Rent',
            'amount' => 15000,
            'note' => 'Studio rent',
        ], $override);
    }

    public function test_admin_can_add_an_expense(): void
    {
        $this->admin();

        $this->postJson('/api/expenses', $this->valid())
            ->assertCreated()
            ->assertJsonFragment(['category' => 'Rent']);

        $this->assertDatabaseHas('expenses', ['category' => 'Rent', 'amount' => 15000]);
    }

    public function test_date_category_and_amount_are_required(): void
    {
        $this->admin();

        $this->postJson('/api/expenses', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['expense_date', 'category', 'amount']);
    }

    public function test_rejects_bad_category_zero_amount_and_future_date(): void
    {
        $this->admin();

        $this->postJson('/api/expenses', $this->valid(['category' => 'Holidays']))
            ->assertJsonValidationErrors(['category']);
        $this->postJson('/api/expenses', $this->valid(['amount' => 0]))
            ->assertJsonValidationErrors(['amount']);
        $this->postJson('/api/expenses', $this->valid(['amount' => 'abc']))
            ->assertJsonValidationErrors(['amount']);
        $this->postJson('/api/expenses', $this->valid(['expense_date' => now()->addDays(3)->toDateString()]))
            ->assertJsonValidationErrors(['expense_date']);
    }

    public function test_admin_can_edit_an_expense(): void
    {
        $this->admin();
        $expense = Expense::create($this->valid());

        $this->putJson("/api/expenses/{$expense->id}", $this->valid(['amount' => 16000, 'note' => 'Rent rise']))
            ->assertOk();

        $this->assertDatabaseHas('expenses', ['id' => $expense->id, 'amount' => 16000, 'note' => 'Rent rise']);
    }

    public function test_admin_can_delete_an_expense(): void
    {
        $this->admin();
        $expense = Expense::create($this->valid());

        $this->deleteJson("/api/expenses/{$expense->id}")->assertOk();

        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_monthly_list_shows_only_that_month_with_totals(): void
    {
        $this->admin();
        Expense::create($this->valid(['expense_date' => '2026-11-03', 'category' => 'Rent', 'amount' => 15000]));
        Expense::create($this->valid(['expense_date' => '2026-11-10', 'category' => 'Rent', 'amount' => 500]));
        Expense::create($this->valid(['expense_date' => '2026-11-12', 'category' => 'Marketing', 'amount' => 2500]));
        Expense::create($this->valid(['expense_date' => '2026-10-30', 'category' => 'Shipping', 'amount' => 999]));

        $response = $this->getJson('/api/expenses?month=2026-11')->assertOk();

        $response->assertJsonCount(3, 'expenses');
        $response->assertJsonPath('totals.overall', 18000);
        $response->assertJsonPath('totals.by_category.Rent', 15500);
        $response->assertJsonPath('totals.by_category.Marketing', 2500);
        $response->assertJsonMissingPath('totals.by_category.Shipping');
    }

    public function test_staff_cannot_view_or_change_expenses(): void
    {
        $expense = Expense::create($this->valid());
        $this->staff();

        $this->getJson('/api/expenses')->assertForbidden();
        $this->postJson('/api/expenses', $this->valid())->assertForbidden();
        $this->putJson("/api/expenses/{$expense->id}", $this->valid(['amount' => 1]))->assertForbidden();
        $this->deleteJson("/api/expenses/{$expense->id}")->assertForbidden();

        $this->assertDatabaseHas('expenses', ['id' => $expense->id, 'amount' => 15000]);
    }
        public function test_guest_cannot_use_expenses(): void
    {
        $this->getJson('/api/expenses')->assertUnauthorized();
        $this->postJson('/api/expenses', $this->valid())->assertUnauthorized();
    }
}