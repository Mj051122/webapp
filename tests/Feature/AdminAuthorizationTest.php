<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_non_staff_user_cannot_access_admin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_cashier_cannot_edit_products(): void
    {
        $category = Category::create([
            'name' => 'Burgers',
            'icon' => 'fa-burger',
            'key' => 'burgers',
            'sort_order' => 1,
        ]);

        $this->actingAsRole('Cashier');

        $this->post(route('admin.products.store'), [
            'name' => 'Unauthorized Burger',
            'description' => 'Should not be created',
            'price' => 99,
            'category_id' => $category->id,
            'is_available' => '1',
            'stock_quantity' => 10,
            'low_stock_threshold' => 2,
        ])->assertForbidden();

        $this->assertDatabaseMissing('products', [
            'name' => 'Unauthorized Burger',
        ]);
    }

    public function test_kitchen_staff_cannot_access_inventory_or_user_management(): void
    {
        $this->actingAsRole('Kitchen Staff');

        $this->get(route('admin.products'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_inventory_staff_cannot_cancel_orders(): void
    {
        $order = Order::create([
            'queue_number' => 1,
            'order_date' => now()->toDateString(),
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
            'customer_name' => 'Guest',
            'status' => 'Pending',
            'total' => 0,
        ]);

        $this->actingAsRole('Inventory Staff');

        $this->patch(route('admin.orders.status', $order), [
            'status' => 'Cancelled',
        ])->assertForbidden();
    }

    public function test_manager_can_view_reports(): void
    {
        $this->actingAsRole('Manager');

        $this->get(route('admin.agent-effectiveness'))
            ->assertOk();
    }

    public function test_inventory_staff_can_access_products_and_categories_but_not_users(): void
    {
        $category = Category::create([
            'name' => 'Burgers',
            'icon' => 'fa-burger',
            'key' => 'burgers',
            'sort_order' => 1,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Classic Burger',
            'description' => 'Fresh burger with house sauce',
            'price' => 79,
            'image_url' => 'https://example.com/burger.png',
            'is_bestseller' => false,
            'is_sulit' => false,
            'is_available' => true,
            'stock_quantity' => 12,
            'low_stock_threshold' => 3,
        ]);

        $this->actingAsRole('Inventory Staff');

        $this->get(route('admin.products'))->assertOk();
        $this->get(route('admin.categories'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_super_admin_can_access_user_management(): void
    {
        $this->actingAsAdmin();

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('User Management');

        $this->get(route('admin.roles.index'))->assertOk();
        $this->get(route('admin.permissions.index'))->assertOk();
        $this->get(route('admin.stock-movements.index'))->assertOk();
        $this->get(route('admin.activity-logs.index'))->assertOk();
    }
}
