<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = "sku,name,category,colour,size,unit_price,quantity,reorder_level\n";

    private function file(string $body): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('products.csv', self::HEADER . $body);
    }

    private function send(string $url, UploadedFile $file, bool $login = true)
    {
        if ($login) {
            $this->actingAs(User::factory()->create(), 'sanctum');
        }

        return $this->post($url, ['file' => $file], ['Accept' => 'application/json']);
    }

    public function test_preview_checks_file_without_saving(): void
    {
        $res = $this->send('/api/products/import/preview', $this->file("RHV-WK-01-BLK-S,Knit,Women's Knitwear,Black,S,6999,10,0\n"));

        $res->assertOk()->assertJson(['total' => 1, 'valid' => 1, 'can_import' => true]);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_import_creates_products_and_categories(): void
    {
        $res = $this->send('/api/products/import', $this->file(
            "RHV-WK-01-BLK-S,Knit,Women's Knitwear,Black,S,6999,10,0\n" .
            "RHV-MK-01-BLK-M,Knit M,Men's Knitwear,Black,M,10500,10,0\n"
        ));

        $res->assertCreated()->assertJson(['imported' => 2]);
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseCount('categories', 2);
        $this->assertDatabaseHas('products', ['sku' => 'RHV-WK-01-BLK-S', 'unit_price' => 6999]);
    }

    public function test_empty_price_becomes_zero(): void
    {
        $this->send('/api/products/import', $this->file("RHV-WK-01-BLK-S,Knit,Women's Knitwear,Black,S,,10,0\n"))->assertCreated();

        $this->assertEquals(0, Product::first()->unit_price);
    }

    public function test_opening_stock_movement_is_recorded(): void
    {
        $this->send('/api/products/import', $this->file("RHV-WK-01-BLK-S,Knit,Women's Knitwear,Black,S,6999,10,0\n"))->assertCreated();

        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertEquals(10, StockMovement::first()->quantity);
    }

    public function test_existing_sku_blocks_the_whole_file(): void
    {
        $cat = Category::create(['name' => "Women's Knitwear"]);
        Product::create(['sku' => 'RHV-WK-01-BLK-S', 'name' => 'Old', 'category_id' => $cat->id, 'quantity' => 1]);

        $res = $this->send('/api/products/import', $this->file(
            "RHV-WK-01-BLK-S,Knit,Women's Knitwear,Black,S,6999,10,0\n" .
            "RHV-WK-01-BLK-M,Knit,Women's Knitwear,Black,M,6999,10,0\n"
        ));

        $res->assertStatus(422);
        $this->assertDatabaseCount('products', 1);
    }

    public function test_wrong_sku_format_is_rejected(): void
    {
        $res = $this->send('/api/products/import', $this->file("BAD-SKU,Knit,Women's Knitwear,Black,S,6999,10,0\n"));

        $res->assertStatus(422);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_duplicate_sku_in_file_is_rejected(): void
    {
        $res = $this->send('/api/products/import', $this->file(
            "RHV-WK-01-BLK-S,Knit,Women's Knitwear,Black,S,6999,10,0\n" .
            "RHV-WK-01-BLK-S,Knit,Women's Knitwear,Black,S,6999,10,0\n"
        ));

        $res->assertStatus(422);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_missing_required_column_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('products.csv', "sku,name\nRHV-WK-01-BLK-S,Knit\n");

        $this->send('/api/products/import/preview', $file)->assertStatus(422)->assertJsonValidationErrors('file');
    }

    public function test_guest_cannot_import(): void
    {
        $this->send('/api/products/import', $this->file("RHV-WK-01-BLK-S,Knit,Women's Knitwear,Black,S,6999,10,0\n"), false)->assertUnauthorized();
    }
}