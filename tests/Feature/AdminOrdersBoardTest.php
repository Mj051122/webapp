<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrdersBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_page_shows_active_columns_and_hides_terminal_orders(): void
    {
        $product = $this->product();

        $this->order($product, ['queue_number' => 1, 'customer_name' => 'Alice', 'status' => 'Pending']);
        $this->order($product, ['queue_number' => 2, 'customer_name' => 'Ben', 'status' => 'Preparing']);
        $this->order($product, ['queue_number' => 3, 'customer_name' => 'Cara', 'status' => 'Ready']);
        $this->order($product, ['queue_number' => 4, 'customer_name' => 'Dana', 'status' => 'Served']);
        $this->order($product, ['queue_number' => 5, 'customer_name' => 'Eli', 'status' => 'Cancelled']);

        $this->actingAsAdmin();

        $response = $this->get(route('admin.orders'));

        $response
            ->assertOk()
            ->assertSee('New Orders')
            ->assertSee('Preparing')
            ->assertSee('Ready')
            ->assertSee('Alice')
            ->assertSee('Ben')
            ->assertSee('Cara')
            ->assertDontSee('Dana')
            ->assertDontSee('Eli');
    }

    public function test_orders_page_filters_active_tickets_across_all_columns(): void
    {
        $burger = $this->product(['name' => 'Classic Burger']);
        $shake = $this->product(['name' => 'Mango Shake'], 'drinks');

        $this->order($burger, [
            'queue_number' => 1,
            'customer_name' => 'Alice',
            'status' => 'Pending',
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
        ]);
        $this->order($shake, [
            'queue_number' => 2,
            'customer_name' => 'Bob',
            'status' => 'Ready',
            'order_type' => 'Take Out',
            'payment_method' => 'Cashless',
        ]);

        $this->actingAsAdmin();

        $response = $this->get(route('admin.orders', [
            'q' => 'Mango',
            'type' => 'Take Out',
            'payment' => 'Cashless',
        ]));

        $response
            ->assertOk()
            ->assertSee('Bob')
            ->assertSee('Mango Shake')
            ->assertDontSee('Alice')
            ->assertDontSee('Classic Burger');
    }

    public function test_order_can_move_through_active_workflow_to_served(): void
    {
        $order = $this->order($this->product(), ['status' => 'Pending']);

        $this->actingAsAdmin();

        $this->patch(route('admin.orders.status', $order), ['status' => 'Preparing'])
            ->assertRedirect(route('admin.orders'));
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'Preparing']);

        $this->patch(route('admin.orders.status', $order), ['status' => 'Ready'])
            ->assertRedirect(route('admin.orders'));
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'Ready']);

        $this->patch(route('admin.orders.status', $order), ['status' => 'Served'])
            ->assertRedirect(route('admin.orders'));
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'Served']);

        $this->get(route('admin.orders'))
            ->assertOk()
            ->assertDontSee('#' . str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT));
    }

    public function test_ajax_status_update_returns_board_payload(): void
    {
        $order = $this->order($this->product(), ['queue_number' => 7, 'status' => 'Pending']);

        $this->actingAsAdmin();

        $response = $this
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->patch(route('admin.orders.status', $order), ['status' => 'Preparing']);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('target_status', 'Preparing')
            ->assertJsonPath('is_terminal', false)
            ->assertJsonPath('counts.pending', 0)
            ->assertJsonPath('counts.preparing', 1);

        $this->assertStringContainsString('data-order-card="' . $order->id . '"', $response->json('order_html'));
        $this->assertStringContainsString('Mark Ready', $response->json('order_html'));
    }

    public function test_ajax_cancel_restores_stock_and_removes_ticket_from_board(): void
    {
        $product = $this->product(['stock_quantity' => 10]);

        $this->postJson(route('orders.store'), [
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
            'customer_name' => 'Guest',
            'items' => [
                ['id' => $product->id, 'qty' => 3],
            ],
        ])->assertOk();

        $order = Order::firstOrFail();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 7]);

        $this->actingAsAdmin();

        $response = $this
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->patch(route('admin.orders.status', $order), ['status' => 'Cancelled']);

        $response
            ->assertOk()
            ->assertJsonPath('target_status', 'Cancelled')
            ->assertJsonPath('is_terminal', true)
            ->assertJsonPath('order_html', null)
            ->assertJsonPath('counts.pending', 0);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 10]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'Cancelled']);
    }

    private function product(array $overrides = [], string $categoryKey = 'burgers'): Product
    {
        $category = Category::firstOrCreate(
            ['key' => $categoryKey],
            [
                'name' => ucfirst($categoryKey),
                'icon' => 'fa-burger',
                'sort_order' => 1,
            ]
        );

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

    private function order(Product $product, array $overrides = []): Order
    {
        $queueNumber = $overrides['queue_number'] ?? (Order::count() + 1);
        $status = $overrides['status'] ?? 'Pending';

        $order = Order::create(array_merge([
            'queue_number' => $queueNumber,
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
            'customer_name' => 'Guest',
            'status' => $status,
            'total' => (float) $product->price,
        ], $overrides));

        if (in_array($status, ['Served', 'Cancelled'], true)) {
            $order->forceFill([
                'handled_at' => now(),
                'handle_time_seconds' => 300,
            ])->save();
        }

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'qty' => 1,
            'price' => $product->price,
            'subtotal' => $product->price,
        ]);

        return $order->fresh('items.product');
    }
}
