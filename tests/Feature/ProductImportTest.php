<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = 'sku,name,category,colour,size,unit_price,quantity,reorder_level';

    private function csv(array $lines): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('products.csv', implode("\n", $lines));
    }

    private function upload(string $url, array $lines)
    {
        return $this->withHeader('Accept', 'application/json')
            ->post($url, ['file' => $this->csv($lines)]);
    }

    private function signIn(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');
    }

    public function test_preview_reports_valid_rows_without_saving(): void
    {
        $this->signIn();

        $response = $this->upload('/api/products/import/preview', [
            self::HEADER,
            "RHV-WK-01-BLK-S,Knit Top,Women's Knitwear,Black,S,,0,0",
            "RHV-WK-01-BLK-M,Knit Top,Women's Knitwear,Black,M,,0,0",
        ]);

        $response->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('valid', 2)
            ->assertJsonPath('can_import', true);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_import_creates_products_and_categories(): void
    {
        $this->signIn();

        $this->upload('/api/products/import', [
            self::HEADER,
            "RHV-WK-01-BLK-S,Knit Top,Women's Knitwear,Black,S,,0,0",
            "RHV-MP-02-NVY-32,Chino,Men's Pants,Navy,32,,0,0",
        ])->assertCreated()->assertJsonPath('created', 2);

        $this->assertDatabaseHas('products', ['sku' => 'RHV-WK-01-BLK-S']);
        $this->assertDatabaseHas('categories', ['name' => "Men's Pants"]);
        $this->assertDatabaseCount('products', 2);
    }

    public function test_empty_price_is_saved_as_zero(): void
    {
        $this->signIn();

        $this->upload('/api/products/import', [
            self::HEADER,
            "RHV-WK-01-BLK-S,Knit Top,Women's Knitwear,Black,S,,0,0",
        ])->assertCreated();

        $this->assertEquals(0, Product::where('sku', 'RHV-WK-01-BLK-S')->value('unit_price'));
    }

    public function test_opening_stock_creates_a_movement(): void
    {
        $this->signIn();

        $this->upload('/api/products/import', [
            self::HEADER,
            "RHV-WK-01-BLK-S,Knit Top,Women's Knitwear,Black,S,0,5,2",
        ])->assertCreated();

        $this->assertDatabaseHas('stock_movements', ['type' => 'in', 'quantity' => 5]);
    }

    public function test_existing_sku_blocks_the_whole_import(): void
    {
        $this->signIn();
        Product::create(['sku' => 'RHV-WK-01-BLK-S', 'name' => 'Old', 'unit_price' => 0]);

        $this->upload('/api/products/import', [
            self::HEADER,
            "RHV-WK-01-BLK-S,Knit Top,Women's Knitwear,Black,S,,0,0",
            "RHV-WK-01-BLK-M,Knit Top,Women's Knitwear,Black,M,,0,0",
        ])->assertStatus(422)->assertJsonPath('errors.0.line', 2);

        $this->assertDatabaseCount('products', 1);
    }

    public function test_wrong_sku_format_is_reported(): void
    {
        $this->signIn();

        $this->upload('/api/products/import/preview', [
            self::HEADER,
            "BAD-SKU,Knit Top,Women's Knitwear,Black,S,,0,0",
        ])->assertOk()->assertJsonPath('can_import', false)->assertJsonPath('errors.0.sku', 'BAD-SKU');
    }

    public function test_duplicate_sku_inside_the_file_is_reported(): void
    {
        $this->signIn();

        $this->upload('/api/products/import', [
            self::HEADER,
            "RHV-WK-01-BLK-S,Knit Top,Women's Knitwear,Black,S,,0,0",
            "RHV-WK-01-BLK-S,Knit Top,Women's Knitwear,Black,S,,0,0",
        ])->assertStatus(422);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_missing_column_is_rejected(): void
    {
        $this->signIn();

        $this->upload('/api/products/import', [
            'sku,name',
            'RHV-WK-01-BLK-S,Knit Top',
        ])->assertStatus(422)->assertJsonValidationErrors('file');
    }

    public function test_guest_cannot_import(): void
    {
        $this->upload('/api/products/import', [self::HEADER])->assertUnauthorized();
    }
}