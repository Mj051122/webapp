<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path('uploads/testing'));

        parent::tearDown();
    }

    public function test_admin_can_add_a_product_from_the_products_page(): void
    {
        $category = Category::create([
            'name' => 'Burgers',
            'icon' => 'fa-burger',
            'key' => 'burgers',
            'sort_order' => 1,
        ]);

        $this->actingAsAdmin();

        $response = $this
            ->post(route('admin.products.store'), [
                '_product_form' => 'add',
                'name' => 'Classic Burger',
                'description' => 'Fresh burger with house sauce',
                'price' => '79.50',
                'category_id' => $category->id,
                'image_url' => 'https://example.com/burger.png',
                'is_bestseller' => '1',
                'is_sulit' => '0',
                'is_available' => '1',
                'stock_quantity' => '24',
                'low_stock_threshold' => '4',
            ]);

        $response
            ->assertRedirect(route('admin.products'))
            ->assertSessionHas('success', 'Product added successfully.');

        $this->assertDatabaseHas('products', [
            'name' => 'Classic Burger',
            'category_id' => $category->id,
            'price' => 79.50,
            'is_bestseller' => true,
            'is_sulit' => false,
            'is_available' => true,
            'stock_quantity' => 24,
            'low_stock_threshold' => 4,
        ]);
    }

    public function test_admin_can_update_a_product_from_the_edit_button_form(): void
    {
        $category = Category::create([
            'name' => 'Drinks',
            'icon' => 'fa-mug-saucer',
            'key' => 'drinks',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Old Shake',
            'description' => 'Old description',
            'price' => 55,
            'image_url' => 'https://example.com/old.png',
            'is_bestseller' => true,
            'is_sulit' => true,
            'is_available' => true,
        ]);

        $this->actingAsAdmin();

        $response = $this
            ->put(route('admin.products.update', $product), [
                '_product_form' => 'edit-' . $product->id,
                'name' => 'Mango Shake',
                'description' => 'Fresh mango smoothie',
                'price' => '69.00',
                'category_id' => $category->id,
                'image_url' => 'https://example.com/mango.png',
                'is_bestseller' => '0',
                'is_sulit' => '0',
                'is_available' => '0',
                'stock_quantity' => '7',
                'low_stock_threshold' => '2',
                'stock_reason' => 'QA stock adjustment',
            ]);

        $response
            ->assertRedirect(route('admin.products'))
            ->assertSessionHas('success', 'Product updated successfully.');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Mango Shake',
            'description' => 'Fresh mango smoothie',
            'price' => 69.00,
            'is_bestseller' => false,
            'is_sulit' => false,
            'is_available' => false,
            'stock_quantity' => 7,
            'low_stock_threshold' => 2,
        ]);
    }

    public function test_admin_can_upload_product_image_from_local_file(): void
    {
        $category = Category::create([
            'name' => 'Drinks',
            'icon' => 'fa-mug-saucer',
            'key' => 'drinks',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Old Shake',
            'description' => 'Old description',
            'price' => 55,
            'image_url' => 'https://example.com/old.png',
            'is_bestseller' => false,
            'is_sulit' => false,
            'is_available' => true,
            'stock_quantity' => 12,
            'low_stock_threshold' => 3,
        ]);

        $this->actingAsAdmin();

        $this->put(route('admin.products.update', $product), [
            '_product_form' => 'edit-' . $product->id,
            'name' => 'Mango Shake',
            'description' => 'Fresh mango smoothie',
            'price' => '69.00',
            'category_id' => $category->id,
            'image_file' => $this->fakePngUpload('mango.png'),
            'is_bestseller' => '0',
            'is_sulit' => '0',
            'is_available' => '1',
            'stock_quantity' => '12',
            'low_stock_threshold' => '3',
            'stock_reason' => 'No stock change',
        ])->assertRedirect(route('admin.products'));

        $product->refresh();

        $this->assertStringStartsWith('/uploads/testing/products/', $product->image_url);
        $this->assertFileExists(public_path(ltrim($product->image_url, '/')));
    }

    public function test_admin_can_upload_category_image_from_local_file(): void
    {
        $category = Category::create([
            'name' => 'Drinks',
            'icon' => 'fa-mug-saucer',
            'key' => 'drinks',
            'sort_order' => 1,
        ]);

        $this->actingAsAdmin();

        $this->put(route('admin.categories.update', $category), [
            'name' => 'Cold Drinks',
            'key' => 'cold-drinks',
            'sort_order' => '2',
            'icon_file' => $this->fakePngUpload('drinks.png'),
        ])->assertRedirect(route('admin.categories'));

        $category->refresh();

        $this->assertStringStartsWith('/uploads/testing/categories/', $category->icon);
        $this->assertSame($category->icon, $category->image_url);
        $this->assertFileExists(public_path(ltrim($category->icon, '/')));
    }

    public function test_products_page_shows_category_add_product_button(): void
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

        $this->actingAsAdmin();

        $this->get(route('admin.products', ['sort' => 'category']))
            ->assertOk()
            ->assertSee('product-category-add-btn')
            ->assertSee('data-category-id="' . $category->id . '"', false)
            ->assertSee('Add Product')
            ->assertSee('image-upload-field')
            ->assertSee('Choose Image')
            ->assertSee('Keeping current image');
    }

    public function test_product_stock_and_price_validation_rejects_invalid_values(): void
    {
        $category = Category::create([
            'name' => 'Burgers',
            'icon' => 'fa-burger',
            'key' => 'burgers',
            'sort_order' => 1,
        ]);

        $this->actingAsAdmin();

        $this->post(route('admin.products.store'), [
            '_product_form' => 'add',
            'name' => 'Invalid Product',
            'description' => 'Bad stock',
            'price' => '-1',
            'category_id' => $category->id,
            'stock_quantity' => '-5',
            'low_stock_threshold' => '2',
        ])
            ->assertSessionHasErrors(['price', 'stock_quantity']);

        $this->assertDatabaseMissing('products', [
            'name' => 'Invalid Product',
        ]);
    }

    private function fakePngUpload(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'high-streak-upload-');

        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII='
        ));

        return new UploadedFile($path, $name, 'image/png', null, true);
    }
}
