<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\StockMovement;
use App\Services\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->orderBy('name')->get();
        return response()->json($products);
    }

    public function store(Request $request)
    {
        $data = $this->validatedProductData($request);

        $product = DB::transaction(function () use ($data, $request) {
            $product = Product::create($data);

            if ((int) $product->stock_quantity > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'addition',
                    'quantity' => (int) $product->stock_quantity,
                    'previous_stock' => 0,
                    'new_stock' => (int) $product->stock_quantity,
                    'reason' => 'Initial product stock',
                    'reference_type' => Product::class,
                    'reference_id' => $product->id,
                    'created_by' => Auth::id(),
                ]);
            }

            ActivityLogger::log('product created', $product->name . ' was created.', $product, $request);

            return $product;
        });

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'product' => $product->load('category')], 201);
        }

        return redirect()
            ->route('admin.products')
            ->with('success', 'Product added successfully.');
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validatedProductData($request, true);

        if (array_key_exists('stock_quantity', $data) && (int) $data['stock_quantity'] !== (int) $product->stock_quantity) {
            $request->validate([
                'stock_reason' => 'required|string|max:255',
            ]);
        }

        DB::transaction(function () use ($product, $data, $request) {
            $lockedProduct = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $previousStock = (int) $lockedProduct->stock_quantity;

            $lockedProduct->update($data);

            if (array_key_exists('stock_quantity', $data) && (int) $data['stock_quantity'] !== $previousStock) {
                StockMovement::create([
                    'product_id' => $lockedProduct->id,
                    'type' => 'adjustment',
                    'quantity' => abs((int) $data['stock_quantity'] - $previousStock),
                    'previous_stock' => $previousStock,
                    'new_stock' => (int) $lockedProduct->stock_quantity,
                    'reason' => $request->input('stock_reason', 'Product stock adjustment'),
                    'reference_type' => Product::class,
                    'reference_id' => $lockedProduct->id,
                    'created_by' => Auth::id(),
                ]);
            }

            ActivityLogger::log('product updated', $lockedProduct->name . ' was updated.', $lockedProduct, $request);
        });

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'product' => $product->fresh('category')]);
        }

        return redirect()
            ->route('admin.products')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $product->update(['is_available' => false]);
        $product->delete();
        ActivityLogger::log('product deleted', $product->name . ' was archived.', $product);

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()
            ->route('admin.products')
            ->with('success', 'Product archived successfully.');
    }

    public function restock(Request $request, Product $product)
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:1|max:1000000',
            'reason' => 'required|string|max:255',
        ]);

        DB::transaction(function () use ($product, $data, $request) {
            $lockedProduct = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $previousStock = (int) $lockedProduct->stock_quantity;
            $lockedProduct->increment('stock_quantity', $data['quantity']);
            $lockedProduct->refresh();

            StockMovement::create([
                'product_id' => $lockedProduct->id,
                'type' => 'addition',
                'quantity' => $data['quantity'],
                'previous_stock' => $previousStock,
                'new_stock' => (int) $lockedProduct->stock_quantity,
                'reason' => $data['reason'],
                'reference_type' => Product::class,
                'reference_id' => $lockedProduct->id,
                'created_by' => Auth::id(),
            ]);

            ActivityLogger::log('stock adjusted', $lockedProduct->name . ' was restocked by ' . $data['quantity'] . '.', $lockedProduct, $request);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'product' => $product->fresh('category'),
            ]);
        }

        return redirect()
            ->route('admin.products')
            ->with('success', $product->name . ' restocked successfully.');
    }

    private function validatedProductData(Request $request, bool $partial = false): array
    {
        $nameRule = $partial ? 'sometimes|required|string|max:255' : 'required|string|max:255';
        $priceRule = $partial ? 'sometimes|required|numeric|min:0' : 'required|numeric|min:0';
        $categoryRule = $partial ? 'sometimes|required|exists:categories,id' : 'required|exists:categories,id';
        $stockRule = $partial ? 'sometimes|required|integer|min:0|max:1000000' : 'sometimes|required|integer|min:0|max:1000000';
        $thresholdRule = $partial ? 'sometimes|required|integer|min:0|max:1000000' : 'sometimes|required|integer|min:0|max:1000000';

        $data = $request->validate([
            'name'          => $nameRule,
            'price'         => $priceRule,
            'category_id'   => $categoryRule,
            'description'   => 'nullable|string',
            'image_url'     => $this->imageReferenceRules(),
            'image_file'    => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
            'is_bestseller' => 'sometimes|boolean',
            'is_sulit'      => 'sometimes|boolean',
            'is_available'  => 'sometimes|boolean',
            'stock_quantity' => $stockRule,
            'low_stock_threshold' => $thresholdRule,
            'stock_reason' => 'nullable|string|max:255',
        ]);

        unset($data['stock_reason']);
        unset($data['image_file']);

        if ($request->hasFile('image_file')) {
            $data['image_url'] = $this->storeUploadedImage($request->file('image_file'), 'products');
        } elseif (array_key_exists('image_url', $data) && blank($data['image_url'])) {
            $data['image_url'] = null;
        }

        foreach (['is_bestseller', 'is_sulit', 'is_available'] as $field) {
            if ($request->has($field)) {
                $data[$field] = $request->boolean($field);
            }
        }

        if (! $partial) {
            $data['is_bestseller'] ??= false;
            $data['is_sulit'] ??= false;
            $data['is_available'] ??= true;
            $data['stock_quantity'] ??= 50;
            $data['low_stock_threshold'] ??= 5;
        }

        return $data;
    }

    // Categories
    public function categories()
    {
        $categories = Category::withCount('products')->orderBy('sort_order')->get();
        return response()->json($categories);
    }

    public function storeCategory(Request $request)
    {
        $data = $this->validatedCategoryData($request);

        $data['sort_order'] ??= 0;

        $category = Category::create($data);
        ActivityLogger::log('category created', $category->name . ' category was created.', $category, $request);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'category' => $category], 201);
        }

        return redirect()
            ->route('admin.categories')
            ->with('success', 'Category added successfully.');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $data = $this->validatedCategoryData($request, $category);

        $data['sort_order'] ??= 0;

        $category->update($data);
        ActivityLogger::log('category updated', $category->name . ' category was updated.', $category, $request);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'category' => $category->fresh()]);
        }

        return redirect()
            ->route('admin.categories')
            ->with('success', 'Category updated successfully.');
    }

    public function destroyCategory(Category $category)
    {
        $category->products()->update(['is_available' => false]);
        $category->delete();
        ActivityLogger::log('category deleted', $category->name . ' category was archived.', $category);

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()
            ->route('admin.categories')
            ->with('success', 'Category archived successfully.');
    }

    private function validatedCategoryData(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'key' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('categories', 'key')->ignore($category?->id),
            ],
            'icon' => $this->imageReferenceRules(255),
            'icon_file' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
            'sort_order' => 'nullable|integer',
        ], [], [
            'icon' => 'image URL',
            'icon_file' => 'uploaded image',
        ]);

        unset($data['icon_file']);

        if ($request->hasFile('icon_file')) {
            $data['icon'] = $this->storeUploadedImage($request->file('icon_file'), 'categories');
        } elseif (array_key_exists('icon', $data) && blank($data['icon'])) {
            $data['icon'] = null;
        }

        return $data;
    }

    /**
     * @return array<int, mixed>
     */
    private function imageReferenceRules(int $max = 255): array
    {
        return [
            'nullable',
            'string',
            'max:' . $max,
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || $value === '') {
                    return;
                }

                if (filter_var($value, FILTER_VALIDATE_URL) || str_starts_with($value, '/uploads/')) {
                    return;
                }

                $fail('The ' . str_replace('_', ' ', $attribute) . ' must be a valid URL or an uploaded image.');
            },
        ];
    }

    private function storeUploadedImage(UploadedFile $file, string $folder): string
    {
        $baseDirectory = app()->environment('testing')
            ? 'uploads/testing/' . $folder
            : 'uploads/' . $folder;
        $targetDirectory = public_path($baseDirectory);

        File::ensureDirectoryExists($targetDirectory);

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $filename = Str::uuid() . '.' . $extension;

        $file->move($targetDirectory, $filename);

        return '/' . $baseDirectory . '/' . $filename;
    }
}
