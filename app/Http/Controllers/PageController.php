<?php

namespace App\Http\Controllers;

use App\Models\DailySequence;

class PageController extends Controller
{
    public function index()
    {
        $products = collect([
            ['id'=>'p1','name'=>'Classic Streak Burger','price'=>79,'category_id'=>'burgers','image_url'=>'https://cdn-icons-png.flaticon.com/512/3075/3075977.png','description'=>'Juicy beef patty with fresh lettuce & special sauce','is_bestseller'=>true,'is_sulit'=>false],
            ['id'=>'p2','name'=>'Double Streak Burger','price'=>129,'category_id'=>'burgers','image_url'=>'https://cdn-icons-png.flaticon.com/512/1046/1046784.png','description'=>'Double beef patty with melted cheese','is_bestseller'=>false,'is_sulit'=>false],
            ['id'=>'p3','name'=>'Bacon Streak Burger','price'=>149,'category_id'=>'burgers','image_url'=>'https://cdn-icons-png.flaticon.com/512/3480/3480823.png','description'=>'Crispy bacon, cheddar & smoky BBQ sauce','is_bestseller'=>false,'is_sulit'=>true],
            ['id'=>'p4','name'=>'Spicy Inferno Burger','price'=>159,'category_id'=>'burgers','image_url'=>'https://cdn-icons-png.flaticon.com/512/878/878052.png','description'=>'Jalapeño, pepper jack & sriracha mayo','is_bestseller'=>true,'is_sulit'=>false],
            ['id'=>'p5','name'=>'2pc Fried Chicken','price'=>99,'category_id'=>'chicken','image_url'=>'https://cdn-icons-png.flaticon.com/512/1046/1046751.png','description'=>'2-piece crispy fried chicken with gravy','is_bestseller'=>true,'is_sulit'=>false],
            ['id'=>'p6','name'=>'Buffalo Wings (6pcs)','price'=>129,'category_id'=>'chicken','image_url'=>'https://cdn-icons-png.flaticon.com/512/1046/1046769.png','description'=>'Spicy buffalo wings with ranch dip','is_bestseller'=>false,'is_sulit'=>false],
            ['id'=>'p7','name'=>'Chicken Rice Meal','price'=>109,'category_id'=>'rice','image_url'=>'https://cdn-icons-png.flaticon.com/512/2515/2515183.png','description'=>'Fried chicken with garlic rice and egg','is_bestseller'=>true,'is_sulit'=>false],
            ['id'=>'p8','name'=>'Pork BBQ Rice','price'=>119,'category_id'=>'rice','image_url'=>'https://cdn-icons-png.flaticon.com/512/2515/2515207.png','description'=>'Grilled pork belly with java rice','is_bestseller'=>true,'is_sulit'=>false],
            ['id'=>'p9','name'=>'Mango Shake','price'=>69,'category_id'=>'drinks','image_url'=>'https://cdn-icons-png.flaticon.com/512/2405/2405506.png','description'=>'Fresh mango smoothie shake','is_bestseller'=>true,'is_sulit'=>false],
            ['id'=>'p10','name'=>'Coke Float','price'=>49,'category_id'=>'drinks','image_url'=>'https://cdn-icons-png.flaticon.com/512/3050/3050131.png','description'=>'Classic Coca-Cola float','is_bestseller'=>false,'is_sulit'=>false],
            ['id'=>'p11','name'=>'Sundae','price'=>49,'category_id'=>'desserts','image_url'=>'https://cdn-icons-png.flaticon.com/512/3075/3075931.png','description'=>'Vanilla soft serve with chocolate drizzle','is_bestseller'=>true,'is_sulit'=>false],
            ['id'=>'p12','name'=>'Leche Flan','price'=>59,'category_id'=>'desserts','image_url'=>'https://cdn-icons-png.flaticon.com/512/3075/3075886.png','description'=>'Creamy caramel flan custard','is_bestseller'=>false,'is_sulit'=>false],
        ]);

        $categories = collect([
            ['id'=>'cat-burgers','name'=>'Burgers','image_url'=>\App\Models\Category::DEFAULT_IMAGE_URLS['burgers'],'key'=>'burgers'],
            ['id'=>'cat-chicken','name'=>'Chicken Meals','image_url'=>\App\Models\Category::DEFAULT_IMAGE_URLS['chicken'],'key'=>'chicken'],
            ['id'=>'cat-rice','name'=>'Rice Meals','image_url'=>\App\Models\Category::DEFAULT_IMAGE_URLS['rice'],'key'=>'rice'],
            ['id'=>'cat-drinks','name'=>'Drinks','image_url'=>\App\Models\Category::DEFAULT_IMAGE_URLS['drinks'],'key'=>'drinks'],
            ['id'=>'cat-desserts','name'=>'Desserts','image_url'=>\App\Models\Category::DEFAULT_IMAGE_URLS['desserts'],'key'=>'desserts'],
        ]);

    $products = \App\Models\Product::with('category')
        ->where('is_available', true)
        ->get()
        ->map(function($p) {
            return [
                'id'            => $p->id,
                'name'          => $p->name,
                'price'         => $p->price,
                'category_id'   => $p->category->key ?? '',
                'image_url'     => $p->image_url,
                'description'   => $p->description,
                'is_bestseller' => $p->is_bestseller,
                'is_sulit'      => $p->is_sulit,
                'is_available'   => $p->is_available,
                'stock_quantity' => $p->stock_quantity,
                'low_stock_threshold' => $p->low_stock_threshold,
                'is_orderable' => $p->isOrderable(),
                'is_low_stock' => $p->isLowStock(),
                'is_out_of_stock' => $p->isOutOfStock(),
            ];
        });

    $categories = \App\Models\Category::orderBy('sort_order')
        ->get()
        ->map(function($c) {
            return [
                'id'        => 'cat-' . $c->key,
                'name'      => $c->name,
                'image_url' => $c->image_url,
                'key'       => $c->key,
            ];
        });

        $nextQueueNumber = str_pad(
            (string) ((DailySequence::whereDate('sequence_date', today())->value('last_number') ?? 0) + 1),
            3,
            '0',
            STR_PAD_LEFT
        );

        return view('customer.index', compact('products', 'categories', 'nextQueueNumber'));
    }
}
