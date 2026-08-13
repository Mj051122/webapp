<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductStockSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_restock_a_product(): void
    {
        $product = $this->product(['stock_quantity' => 2]);

        $this->actingAsAdmin();

        $response = $this->patch(route('admin.products.restock', $product), [
            'quantity' => 8,
            'reason' => 'Manual test restock',
        ]);

        $response
            ->assertRedirect(route('admin.products'))
            ->assertSessionHas('success', $product->name . ' restocked successfully.');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 10,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'addition',
            'quantity' => 8,
            'previous_stock' => 2,
            'new_stock' => 10,
        ]);
    }

    public function test_customer_order_deducts_product_stock(): void
    {
        $product = $this->product(['stock_quantity' => 3]);

        $response = $this->postJson(route('orders.store'), [
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
            'customer_name' => 'Guest',
            'items' => [
                ['id' => $product->id, 'qty' => 2],
            ],
        ]);

        $response
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 1,
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_price' => $product->price,
            'qty' => 2,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'subtraction',
            'quantity' => 2,
            'previous_stock' => 3,
            'new_stock' => 1,
        ]);
    }

    public function test_daily_queue_numbers_are_sequential_and_date_scoped(): void
    {
        $burger = $this->product(['stock_quantity' => 10]);
        $drink = $this->product(['name' => 'Iced Tea', 'stock_quantity' => 10], 'drinks');

        $first = $this->postJson(route('orders.store'), [
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
            'items' => [
                ['id' => $burger->id, 'qty' => 1],
            ],
        ]);

        $second = $this->postJson(route('orders.store'), [
            'order_type' => 'Take Out',
            'payment_method' => 'Cashless',
            'payment_reference' => 'GCASH-1001',
            'items' => [
                ['id' => $drink->id, 'qty' => 1],
            ],
        ]);

        $first->assertOk()->assertJsonPath('queue_number', 1);
        $second->assertOk()->assertJsonPath('queue_number', 2);

        $this->assertDatabaseHas('daily_sequences', [
            'sequence_date' => now()->toDateString(),
            'last_number' => 2,
        ]);
    }

    public function test_customer_cannot_order_more_than_available_stock(): void
    {
        $product = $this->product(['stock_quantity' => 1]);

        $response = $this->postJson(route('orders.store'), [
            'order_type' => 'Take Out',
            'payment_method' => 'Cashless',
            'items' => [
                ['id' => $product->id, 'qty' => 2],
            ],
        ]);

        $response
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Some items no longer have enough stock.',
            ]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 1,
        ]);
    }

    public function test_customer_cannot_order_unavailable_product(): void
    {
        $product = $this->product([
            'stock_quantity' => 10,
            'is_available' => false,
        ]);

        $this->postJson(route('orders.store'), [
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
            'items' => [
                ['id' => $product->id, 'qty' => 1],
            ],
        ])
            ->assertStatus(422)
            ->assertJsonPath('items.0.available', 0);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_menu_includes_out_of_stock_products_as_not_orderable(): void
    {
        $product = $this->product(['stock_quantity' => 0]);

        $response = $this->get(route('home'));

        $response
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('"stock_quantity":0', false)
            ->assertSee('"is_orderable":false', false)
            ->assertSee('"is_out_of_stock":true', false);
    }

    public function test_cancelled_order_restores_product_stock(): void
    {
        $product = $this->product(['stock_quantity' => 5]);
        $this->placeOrder($product, 2);
        $order = Order::first();

        $this->actingAsAdmin();

        $this->patch(route('admin.orders.status', $order), [
            'status' => 'Cancelled',
        ])->assertRedirect(route('admin.orders'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 5,
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'Cancelled',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'restoration',
            'quantity' => 2,
            'new_stock' => 5,
        ]);
    }

    public function test_cancelling_already_cancelled_order_does_not_restore_stock_twice(): void
    {
        $product = $this->product(['stock_quantity' => 5]);
        $this->placeOrder($product, 2);
        $order = Order::first();

        $this->actingAsAdmin();

        $this->patch(route('admin.orders.status', $order), ['status' => 'Cancelled'])
            ->assertRedirect(route('admin.orders'));

        $this->patch(route('admin.orders.status', $order->fresh()), ['status' => 'Cancelled'])
            ->assertStatus(422);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 5,
        ]);

        $this->assertSame(1, \App\Models\StockMovement::where('product_id', $product->id)->where('type', 'restoration')->count());
    }

    public function test_served_order_cannot_be_cancelled_by_cashier(): void
    {
        $product = $this->product(['stock_quantity' => 5]);
        $this->placeOrder($product, 2);
        $order = Order::first();

        $this->actingAsAdmin();
        $this->patch(route('admin.orders.status', $order), ['status' => 'Preparing'])->assertRedirect(route('admin.orders'));
        $this->patch(route('admin.orders.status', $order->fresh()), ['status' => 'Ready'])->assertRedirect(route('admin.orders'));
        $this->patch(route('admin.orders.status', $order->fresh()), ['status' => 'Served'])->assertRedirect(route('admin.orders'));

        $this->actingAsRole('Cashier');
        $this->patch(route('admin.orders.status', $order->fresh()), ['status' => 'Cancelled'])
            ->assertForbidden();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 3,
        ]);
    }

    public function test_served_order_does_not_restore_product_stock(): void
    {
        $product = $this->product(['stock_quantity' => 5]);
        $this->placeOrder($product, 2);
        $order = Order::first();

        $this->actingAsAdmin();

        $this->patch(route('admin.orders.status', $order), ['status' => 'Preparing'])
            ->assertRedirect(route('admin.orders'));
        $this->patch(route('admin.orders.status', $order), ['status' => 'Ready'])
            ->assertRedirect(route('admin.orders'));
        $this->patch(route('admin.orders.status', $order), ['status' => 'Served'])
            ->assertRedirect(route('admin.orders'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 3,
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'Served',
        ]);
    }

    public function test_invalid_restock_is_rejected(): void
    {
        $product = $this->product(['stock_quantity' => 2]);

        $this->actingAsAdmin();

        $this->patch(route('admin.products.restock', $product), [
            'quantity' => 0,
            'reason' => '',
        ])
            ->assertSessionHasErrors(['quantity', 'reason']);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 2,
        ]);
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

    private function placeOrder(Product $product, int $qty): void
    {
        $this->postJson(route('orders.store'), [
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
            'items' => [
                ['id' => $product->id, 'qty' => $qty],
            ],
        ])->assertOk();
    }
}
