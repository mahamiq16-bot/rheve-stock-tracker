<?php

namespace Tests\Unit;

use App\Models\Product;
use Tests\TestCase;

class ProductStockRulesTest extends TestCase
{
    private function product(int $quantity, int $reorder = 5): Product
    {
        $p = new Product();
        $p->quantity = $quantity;
        $p->reorder_level = $reorder;
        return $p;
    }

    public function test_zero_quantity_is_out_of_stock(): void
    {
        $this->assertSame('out', $this->product(0)->stockStatus());
    }

    public function test_quantity_equal_to_reorder_level_is_low(): void
    {
        $this->assertSame('low', $this->product(5)->stockStatus());
    }

    public function test_quantity_below_reorder_level_is_low(): void
    {
        $this->assertSame('low', $this->product(2)->stockStatus());
    }

    public function test_quantity_above_reorder_level_is_ok(): void
    {
        $this->assertSame('ok', $this->product(20)->stockStatus());
    }

    public function test_can_take_out_all_remaining_stock(): void
    {
        $this->assertTrue($this->product(10)->canTakeOut(10));
    }

    public function test_cannot_take_out_more_than_in_stock(): void
    {
        $this->assertFalse($this->product(10)->canTakeOut(11));
    }

    public function test_cannot_take_out_zero(): void
    {
        $this->assertFalse($this->product(10)->canTakeOut(0));
    }
}