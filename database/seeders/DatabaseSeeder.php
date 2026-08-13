<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionTableSeeder::class,
            CreateAdminUserSeeder::class,
        ]);

        foreach ($this->categories() as $categoryData) {
            Category::updateOrCreate(
                ['key' => $categoryData['key']],
                $categoryData
            );
        }

        foreach ($this->products() as $productData) {
            $category = Category::where('key', $productData['key'])->firstOrFail();

            Product::updateOrCreate(
                [
                    'category_id' => $category->id,
                    'name' => $productData['name'],
                ],
                [
                    'description' => $productData['description'],
                    'price' => $productData['price'],
                    'image_url' => $productData['image_url'],
                    'is_bestseller' => $productData['is_bestseller'],
                    'is_sulit' => $productData['is_sulit'],
                    'is_available' => true,
                    'stock_quantity' => $productData['stock_quantity'],
                    'low_stock_threshold' => $productData['low_stock_threshold'],
                ]
            );
        }
    }

    private function categories(): array
    {
        return [
            ['name' => 'Burgers', 'icon' => Category::DEFAULT_IMAGE_URLS['burgers'], 'key' => 'burgers', 'sort_order' => 1],
            ['name' => 'Chicken Meals', 'icon' => Category::DEFAULT_IMAGE_URLS['chicken'], 'key' => 'chicken', 'sort_order' => 2],
            ['name' => 'Rice Meals', 'icon' => Category::DEFAULT_IMAGE_URLS['rice'], 'key' => 'rice', 'sort_order' => 3],
            ['name' => 'Drinks', 'icon' => Category::DEFAULT_IMAGE_URLS['drinks'], 'key' => 'drinks', 'sort_order' => 4],
            ['name' => 'Desserts', 'icon' => Category::DEFAULT_IMAGE_URLS['desserts'], 'key' => 'desserts', 'sort_order' => 5],
            ['name' => 'Combo Meals', 'icon' => 'https://cdn-icons-png.flaticon.com/512/1046/1046786.png', 'key' => 'combo_meals', 'sort_order' => 6],
            ['name' => 'Add-ons', 'icon' => 'https://cdn-icons-png.flaticon.com/512/2921/2921822.png', 'key' => 'add_ons', 'sort_order' => 7],
        ];
    }

    private function products(): array
    {
        return [
            ['key' => 'burgers', 'name' => 'Classic Streak Burger', 'price' => 79, 'description' => 'Signature beef burger with lettuce, onions, pickles, and High Streak sauce.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/3075/3075977.png', 'is_bestseller' => true, 'is_sulit' => true, 'stock_quantity' => 70, 'low_stock_threshold' => 10],
            ['key' => 'burgers', 'name' => 'Spicy Inferno Burger', 'price' => 139, 'description' => 'Crispy chicken burger with spicy mayo, jalapenos, lettuce, and cheese.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/5787/5787016.png', 'is_bestseller' => true, 'is_sulit' => false, 'stock_quantity' => 55, 'low_stock_threshold' => 8],
            ['key' => 'burgers', 'name' => 'Cheesy Streak Burger', 'price' => 99, 'description' => 'Beef patty with melted cheese and classic burger sauce.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/1046/1046784.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 65, 'low_stock_threshold' => 10],
            ['key' => 'burgers', 'name' => 'Double Streak Burger', 'price' => 159, 'description' => 'Double beef patties with cheese, pickles, and smoky sauce.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/3480/3480823.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 45, 'low_stock_threshold' => 7],
            ['key' => 'burgers', 'name' => 'BBQ Bacon Burger', 'price' => 169, 'description' => 'Beef burger with bacon, cheddar, onions, and barbecue sauce.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/3480/3480823.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 35, 'low_stock_threshold' => 6],

            ['key' => 'chicken', 'name' => '1pc Fried Chicken', 'price' => 89, 'description' => 'Crispy fried chicken with gravy on the side.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/1046/1046751.png', 'is_bestseller' => false, 'is_sulit' => true, 'stock_quantity' => 50, 'low_stock_threshold' => 8],
            ['key' => 'chicken', 'name' => '2pc Fried Chicken', 'price' => 149, 'description' => 'Two pieces of crispy fried chicken served with gravy.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/1046/1046751.png', 'is_bestseller' => true, 'is_sulit' => false, 'stock_quantity' => 42, 'low_stock_threshold' => 7],
            ['key' => 'chicken', 'name' => 'Chicken Tenders', 'price' => 119, 'description' => 'Three crispy chicken tenders with a dip of your choice.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/2718/2718224.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 48, 'low_stock_threshold' => 8],
            ['key' => 'chicken', 'name' => 'Spicy Wings', 'price' => 129, 'description' => 'Six-piece wings tossed in spicy glaze.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/1046/1046769.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 36, 'low_stock_threshold' => 6],

            ['key' => 'rice', 'name' => 'Chicken Rice Meal', 'price' => 109, 'description' => 'Crispy chicken with steamed rice and gravy.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/4780/4780045.png', 'is_bestseller' => true, 'is_sulit' => true, 'stock_quantity' => 55, 'low_stock_threshold' => 8],
            ['key' => 'rice', 'name' => 'Pork BBQ Rice', 'price' => 119, 'description' => 'Grilled pork barbecue with rice and house sauce.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/2515/2515207.png', 'is_bestseller' => false, 'is_sulit' => true, 'stock_quantity' => 45, 'low_stock_threshold' => 7],
            ['key' => 'rice', 'name' => 'Burger Steak Rice', 'price' => 99, 'description' => 'Burger steak patty with mushroom gravy over rice.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/2515/2515207.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 50, 'low_stock_threshold' => 8],
            ['key' => 'rice', 'name' => 'Teriyaki Chicken Rice', 'price' => 129, 'description' => 'Chicken strips with teriyaki glaze served over rice.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/4780/4780045.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 32, 'low_stock_threshold' => 6],

            ['key' => 'drinks', 'name' => 'Mango Shake', 'price' => 79, 'description' => 'Fresh mango shake blended smooth and served cold.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/2405/2405506.png', 'is_bestseller' => true, 'is_sulit' => false, 'stock_quantity' => 80, 'low_stock_threshold' => 12],
            ['key' => 'drinks', 'name' => 'Coke Float', 'price' => 69, 'description' => 'Classic cola topped with vanilla soft serve.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/3050/3050131.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 95, 'low_stock_threshold' => 15],
            ['key' => 'drinks', 'name' => 'Iced Tea', 'price' => 49, 'description' => 'House iced tea served chilled.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/2405/2405506.png', 'is_bestseller' => false, 'is_sulit' => true, 'stock_quantity' => 110, 'low_stock_threshold' => 18],
            ['key' => 'drinks', 'name' => 'Bottled Water', 'price' => 30, 'description' => 'Cold bottled drinking water.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/824/824239.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 120, 'low_stock_threshold' => 20],

            ['key' => 'desserts', 'name' => 'Sundae', 'price' => 49, 'description' => 'Vanilla soft serve with chocolate or caramel syrup.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/3075/3075931.png', 'is_bestseller' => true, 'is_sulit' => true, 'stock_quantity' => 45, 'low_stock_threshold' => 8],
            ['key' => 'desserts', 'name' => 'Apple Pie', 'price' => 45, 'description' => 'Crispy pocket pie with warm apple filling.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/3081/3081967.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 35, 'low_stock_threshold' => 6],
            ['key' => 'desserts', 'name' => 'Brownie Cup', 'price' => 69, 'description' => 'Chocolate brownie bites topped with vanilla cream.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/3075/3075931.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 28, 'low_stock_threshold' => 5],

            ['key' => 'combo_meals', 'name' => 'Streak Burger Combo', 'price' => 149, 'description' => 'Classic Streak Burger with fries and iced tea.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/1046/1046786.png', 'is_bestseller' => true, 'is_sulit' => true, 'stock_quantity' => 40, 'low_stock_threshold' => 6],
            ['key' => 'combo_meals', 'name' => 'Chicken Rice Combo', 'price' => 159, 'description' => 'Chicken Rice Meal with iced tea and sundae.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/1046/1046786.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 35, 'low_stock_threshold' => 6],
            ['key' => 'combo_meals', 'name' => 'Family Snack Combo', 'price' => 399, 'description' => 'Two burgers, two chicken pieces, large fries, and four drinks.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/1046/1046786.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 22, 'low_stock_threshold' => 4],

            ['key' => 'add_ons', 'name' => 'Fries', 'price' => 49, 'description' => 'Crispy golden fries with signature seasoning.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/2921/2921822.png', 'is_bestseller' => false, 'is_sulit' => true, 'stock_quantity' => 75, 'low_stock_threshold' => 12],
            ['key' => 'add_ons', 'name' => 'Extra Rice', 'price' => 25, 'description' => 'Steamed rice add-on for rice meals.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/4780/4780045.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 90, 'low_stock_threshold' => 15],
            ['key' => 'add_ons', 'name' => 'Extra Gravy', 'price' => 15, 'description' => 'Rich chicken gravy add-on.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/1046/1046751.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 80, 'low_stock_threshold' => 15],
            ['key' => 'add_ons', 'name' => 'Cheese Sauce', 'price' => 25, 'description' => 'Creamy cheese dip for fries or chicken.', 'image_url' => 'https://cdn-icons-png.flaticon.com/512/1046/1046784.png', 'is_bestseller' => false, 'is_sulit' => false, 'stock_quantity' => 60, 'low_stock_threshold' => 10],
        ];
    }
}
