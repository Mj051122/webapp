<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderReceiptTrackingSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_route_requires_post(): void
    {
        $this->actingAsAdmin();

        $this->get('/admin/logout')->assertStatus(405);
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
    }

    public function test_customer_tracking_page_shows_public_order_status(): void
    {
        $product = $this->product(['name' => 'Classic Streak Burger']);

        $response = $this->postJson(route('orders.store'), [
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
            'customer_name' => 'Maria',
            'items' => [
                ['id' => $product->id, 'qty' => 1],
            ],
        ]);

        $trackingCode = $response->json('tracking_code');

        $this->get(route('orders.track', $trackingCode))
            ->assertOk()
            ->assertSee('Track Order')
            ->assertSee('Classic Streak Burger')
            ->assertSee('#001');
    }

    public function test_receipt_and_history_use_order_item_snapshots_after_product_changes(): void
    {
        $product = $this->product([
            'name' => 'Classic Streak Burger',
            'price' => 99,
        ]);

        $this->postJson(route('orders.store'), [
            'order_type' => 'Take Out',
            'payment_method' => 'Cash',
            'customer_name' => 'Lia',
            'items' => [
                ['id' => $product->id, 'qty' => 1],
            ],
        ])->assertOk();

        $order = Order::firstOrFail();
        $product->update([
            'name' => 'Renamed Burger',
            'price' => 150,
        ]);
        $product->delete();

        $this->actingAsAdmin();
        $this->patch(route('admin.orders.status', $order), ['status' => 'Preparing'])->assertRedirect(route('admin.orders'));
        $this->patch(route('admin.orders.status', $order->fresh()), ['status' => 'Ready'])->assertRedirect(route('admin.orders'));
        $this->patch(route('admin.orders.status', $order->fresh()), ['status' => 'Served'])->assertRedirect(route('admin.orders'));

        $this->get(route('admin.orders.receipt', $order->fresh()))
            ->assertOk()
            ->assertSee('Classic Streak Burger')
            ->assertDontSee('Renamed Burger');

        $this->get(route('admin.all-orders'))
            ->assertOk()
            ->assertSee('Classic Streak Burger')
            ->assertDontSee('Renamed Burger');
    }

    public function test_activity_log_records_admin_actions(): void
    {
        $admin = $this->actingAsAdmin();
        $product = $this->product();

        $this->patch(route('admin.products.restock', $product), [
            'quantity' => 5,
            'reason' => 'QA restock log',
        ])->assertRedirect(route('admin.products'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'stock adjusted',
            'subject_type' => Product::class,
            'subject_id' => $product->id,
        ]);

        $this->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee('stock adjusted');
    }

    private function product(array $overrides = []): Product
    {
        $category = Category::create([
            'name' => 'Burgers',
            'icon' => 'fa-burger',
            'key' => 'burgers',
            'sort_order' => 1,
        ]);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Classic Burger',
            'description' => 'Fresh burger with house sauce',
            'price' => 79,
            'image_url' => 'https://example.com/burger.png',
            'is_bestseller' => false,
            'is_sulit' => false,
            'is_available' => true,
            'stock_quantity' => 50,
            'low_stock_threshold' => 5,
        ], $overrides));
    }
}
