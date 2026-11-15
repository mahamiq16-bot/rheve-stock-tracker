<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (["Men's Pants", "Women's Pants", "Men's Knitwear", "Women's Knitwear"] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}