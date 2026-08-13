<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTopProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_top_selling_products_returns_seven_items(): void
    {
        $this->actingAsAdmin();

        $category = Category::create([
            'name' => 'Burgers',
            'icon' => 'fa-burger',
            'key' => 'burgers',
            'sort_order' => 1,
        ]);

        foreach (range(1, 8) as $index) {
            $product = Product::create([
                'category_id' => $category->id,
                'name' => 'Top Product ' . $index,
                'description' => 'Dashboard test product',
                'price' => 100 - $index,
                'image_url' => '/uploads/products/top-product-' . $index . '.png',
                'is_bestseller' => $index <= 4,
                'is_sulit' => false,
                'is_available' => true,
                'stock_quantity' => 50,
                'low_stock_threshold' => 5,
            ]);

            $order = Order::create([
                'queue_number' => $index,
                'order_date' => now()->toDateString(),
                'order_type' => 'Dine In',
                'payment_method' => 'Cash',
                'payment_status' => 'paid',
                'customer_name' => 'Guest',
                'status' => 'Served',
                'total' => 1000 - ($index * 10),
                'handled_at' => now(),
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_price' => $product->price,
                'product_image' => $product->image_url,
                'category_name' => $category->name,
                'qty' => 1,
                'price' => $product->price,
                'subtotal' => 1000 - ($index * 10),
            ]);
        }

        $response = $this->getJson(route('admin.dashboard.range', ['range' => '1d']));

        $response
            ->assertOk()
            ->assertJsonCount(7, 'analytics.topProducts')
            ->assertJsonPath('analytics.topProducts.0.name', 'Top Product 1')
            ->assertJsonPath('analytics.topProducts.6.name', 'Top Product 7');
    }
}
