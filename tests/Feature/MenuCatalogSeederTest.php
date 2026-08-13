<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_realistic_catalog_with_limited_highlights(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(7, Category::count());
        $this->assertSame(27, Product::count());

        $this->assertSame(7, Product::where('is_bestseller', true)->count());
        $this->assertLessThanOrEqual(10, Product::where('is_sulit', true)->count());

        $this->assertDatabaseHas('products', [
            'name' => 'Classic Streak Burger',
            'price' => 79,
        ]);
        $this->assertDatabaseHas('products', [
            'name' => '2pc Fried Chicken',
            'price' => 149,
        ]);
        $this->assertDatabaseHas('products', [
            'name' => 'Iced Tea',
            'price' => 49,
        ]);
    }
}
