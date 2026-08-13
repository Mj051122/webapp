<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', 'all');
        $productId = (string) $request->query('product', 'all');

        $query = StockMovement::query()
            ->with(['product', 'creator'])
            ->when($type !== 'all', fn (Builder $query) => $query->where('type', $type))
            ->when($productId !== 'all', fn (Builder $query) => $query->where('product_id', $productId))
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $searchQuery) use ($search) {
                    $searchQuery
                        ->where('reason', 'like', '%' . $search . '%')
                        ->orWhereHas('product', fn (Builder $productQuery) => $productQuery->where('name', 'like', '%' . $search . '%'));
                });
            })
            ->latest();

        $movements = $query->paginate(20)->withQueryString();
        $products = Product::withTrashed()->orderBy('name')->get();
        $types = ['addition', 'subtraction', 'restoration', 'adjustment'];

        return view('admin.stock-movements.index', compact('movements', 'products', 'types', 'search', 'type', 'productId'));
    }
}
