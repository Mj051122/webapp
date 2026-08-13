<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAllOrdersHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_shows_terminal_orders_and_hides_active_orders(): void
    {
        $product = $this->product(['name' => 'Classic Burger']);

        $this->order($product, [
            'queue_number' => 11,
            'customer_name' => 'Served Guest',
            'status' => 'Served',
        ]);
        $this->order($product, [
            'queue_number' => 12,
            'customer_name' => 'Cancelled Guest',
            'status' => 'Cancelled',
        ]);
        $this->order($product, [
            'queue_number' => 13,
            'customer_name' => 'Active Pending Guest',
            'status' => 'Pending',
        ]);

        $this->actingAsAdmin();

        $response = $this->get(route('admin.all-orders'));

        $response
            ->assertOk()
            ->assertSee('Finished Tickets')
            ->assertSee('Served Guest')
            ->assertSee('Cancelled Guest')
            ->assertSee('Served')
            ->assertSee('Cancelled')
            ->assertDontSee('Active Pending Guest');
    }

    public function test_history_revenue_only_counts_served_orders_and_tracks_cancellations(): void
    {
        $product = $this->product(['name' => 'Rice Bowl']);

        $this->order($product, ['status' => 'Served', 'total' => 100]);
        $this->order($product, ['status' => 'Served', 'total' => 50]);
        $this->order($product, ['status' => 'Cancelled', 'total' => 999]);

        $this->actingAsAdmin();

        $response = $this->get(route('admin.all-orders'));

        $response
            ->assertOk()
            ->assertSee('Served Revenue')
            ->assertSee('&#8369;150.00', false)
            ->assertSee('Cancelled totals excluded')
            ->assertSee('Cancellations')
            ->assertSee('1');
    }

    public function test_history_search_finds_item_customer_and_queue_number(): void
    {
        $mango = $this->product(['name' => 'Mango Shake'], 'drinks');
        $burger = $this->product(['name' => 'Plain Burger'], 'burgers');

        $this->order($mango, [
            'queue_number' => 42,
            'customer_name' => 'Alice Search',
            'status' => 'Served',
        ]);
        $this->order($burger, [
            'queue_number' => 55,
            'customer_name' => 'Bob Filter',
            'status' => 'Served',
        ]);

        $this->actingAsAdmin();

        $this->get(route('admin.all-orders', ['q' => 'Mango']))
            ->assertOk()
            ->assertSee('Alice Search')
            ->assertDontSee('Bob Filter');

        $this->get(route('admin.all-orders', ['q' => 'Alice']))
            ->assertOk()
            ->assertSee('Mango Shake')
            ->assertDontSee('Plain Burger');

        $this->get(route('admin.all-orders', ['q' => '#042']))
            ->assertOk()
            ->assertSee('Alice Search')
            ->assertDontSee('Bob Filter');
    }

    public function test_history_filters_by_status_type_payment_and_finished_date(): void
    {
        $product = $this->product(['name' => 'Iced Tea']);
        $targetDate = now()->subDay()->setTime(14, 15);

        $this->order($product, [
            'queue_number' => 21,
            'customer_name' => 'Target Cancelled',
            'status' => 'Cancelled',
            'order_type' => 'Take Out',
            'payment_method' => 'Cashless',
            'handled_at' => $targetDate,
        ]);
        $this->order($product, [
            'queue_number' => 22,
            'customer_name' => 'Wrong Status',
            'status' => 'Served',
            'order_type' => 'Take Out',
            'payment_method' => 'Cashless',
            'handled_at' => $targetDate,
        ]);
        $this->order($product, [
            'queue_number' => 23,
            'customer_name' => 'Wrong Date',
            'status' => 'Cancelled',
            'order_type' => 'Take Out',
            'payment_method' => 'Cashless',
            'handled_at' => now()->subDays(7),
        ]);

        $this->actingAsAdmin();

        $this->get(route('admin.all-orders', [
            'status' => 'Cancelled',
            'type' => 'Take Out',
            'payment' => 'Cashless',
            'from' => $targetDate->toDateString(),
            'to' => $targetDate->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Target Cancelled')
            ->assertDontSee('Wrong Status')
            ->assertDontSee('Wrong Date');
    }

    public function test_history_empty_state_appears_when_filters_match_nothing(): void
    {
        $this->order($this->product(), [
            'customer_name' => 'Visible Guest',
            'status' => 'Served',
        ]);

        $this->actingAsAdmin();

        $this->get(route('admin.all-orders', ['q' => 'no-match-ticket']))
            ->assertOk()
            ->assertSee('No history tickets match these filters.')
            ->assertDontSee('Visible Guest');
    }

    private function product(array $overrides = [], string $categoryKey = 'history'): Product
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
        $status = $overrides['status'] ?? 'Served';
        $createdAt = Carbon::parse($overrides['created_at'] ?? now()->subMinutes(10));
        $handledAt = $overrides['handled_at'] ?? (in_array($status, ['Served', 'Cancelled'], true) ? now() : null);
        $handledAt = $handledAt ? Carbon::parse($handledAt) : null;
        $total = (float) ($overrides['total'] ?? $product->price);

        unset($overrides['created_at'], $overrides['handled_at'], $overrides['total']);

        $order = Order::create(array_merge([
            'queue_number' => Order::count() + 1,
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
            'customer_name' => 'Guest',
            'status' => $status,
            'total' => $total,
        ], $overrides));

        $order->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $handledAt ?? $createdAt,
            'handled_at' => $handledAt,
            'handle_time_seconds' => $handledAt ? max(0, $createdAt->diffInSeconds($handledAt)) : null,
            'total' => $total,
        ])->save();

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'qty' => 1,
            'price' => $total,
            'subtotal' => $total,
        ]);

        return $order->fresh('items.product');
    }
}
