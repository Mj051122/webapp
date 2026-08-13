<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'product_name')) {
                $table->string('product_name')->nullable()->after('product_id');
            }

            if (! Schema::hasColumn('order_items', 'product_price')) {
                $table->decimal('product_price', 8, 2)->nullable()->after('product_name');
            }

            if (! Schema::hasColumn('order_items', 'product_image')) {
                $table->string('product_image')->nullable()->after('product_price');
            }

            if (! Schema::hasColumn('order_items', 'category_name')) {
                $table->string('category_name')->nullable()->after('product_image');
            }
        });

        DB::table('order_items')
            ->whereNull('product_name')
            ->orderBy('id')
            ->chunkById(100, function ($items) {
                foreach ($items as $item) {
                    $product = DB::table('products')
                        ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
                        ->where('products.id', $item->product_id)
                        ->select('products.name', 'products.price', 'products.image_url', 'categories.name as category_name')
                        ->first();

                    DB::table('order_items')
                        ->where('id', $item->id)
                        ->update([
                            'product_name' => $product?->name ?? 'Unknown item',
                            'product_price' => $item->price,
                            'product_image' => $product?->image_url,
                            'category_name' => $product?->category_name,
                        ]);
                }
            });

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    public function down(): void
    {
        //
    }
};
