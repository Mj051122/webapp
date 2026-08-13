<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DailySequence;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerLandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_landing_redesign_renders_without_breaking_order_flow_data(): void
    {
        $category = Category::create([
            'name' => 'Burgers',
            'icon' => 'fa-burger',
            'key' => 'burgers',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Classic Streak Burger',
            'description' => 'Juicy beef patty with fresh lettuce and house sauce',
            'price' => 79,
            'image_url' => 'https://example.com/classic-streak-burger.png',
            'is_bestseller' => true,
            'is_sulit' => false,
            'is_available' => true,
            'stock_quantity' => 40,
            'low_stock_threshold' => 5,
        ]);

        DailySequence::create([
            'sequence_date' => now()->toDateString(),
            'last_number' => 1,
        ]);

        $response = $this->get(route('home'));

        $response
            ->assertOk()
            ->assertSee('Order bold comfort food without the counter wait.')
            ->assertSee('Simple ordering, clear queue')
            ->assertSee('Stock-aware menu')
            ->assertSee('Popular picks moving fast today')
            ->assertSee('Designed for smooth food ordering from first tap to pickup.')
            ->assertSee('#002')
            ->assertSee('Next queue number if you order now')
            ->assertSee('customer-carousel', false)
            ->assertSee('customer-marquee-track', false)
            ->assertDontSee('landing-particles', false)
            ->assertSee($product->name)
            ->assertSee('const DB_PRODUCTS', false)
            ->assertSee('const DB_CATEGORIES', false)
            ->assertSee('Dine In')
            ->assertSee('Take Out');
    }
}
