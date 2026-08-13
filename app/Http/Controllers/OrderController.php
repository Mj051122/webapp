<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\DailySequence;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    // Customer submits a new order
    public function store(Request $request)
    {
        $request->validate([
            'order_type'     => 'required|in:Dine In,Take Out',
            'payment_method' => 'required|in:Cash,Cashless',
            'items'          => 'required|array|min:1',
            'items.*.id'     => 'required|exists:products,id',
            'items.*.qty'    => 'required|integer|min:1',
            'payment_reference' => 'nullable|string|max:255',
        ]);

        $result = DB::transaction(function () use ($request) {
            $orderDate = today()->toDateString();
            $requestedItems = collect($request->items)
                ->groupBy(fn ($item) => (int) $item['id'])
                ->map(fn ($items, $id) => [
                    'id' => (int) $id,
                    'qty' => (int) $items->sum('qty'),
                ]);

            $products = Product::whereIn('id', $requestedItems->keys())
                ->with('category')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $stockErrors = $requestedItems
                ->map(function (array $item) use ($products) {
                    $product = $products->get($item['id']);

                    if (! $product || ! $product->is_available) {
                        return [
                            'id' => $item['id'],
                            'name' => $product?->name ?? 'Unavailable item',
                            'requested' => $item['qty'],
                            'available' => 0,
                        ];
                    }

                    if ($product->stock_quantity < $item['qty']) {
                        return [
                            'id' => $product->id,
                            'name' => $product->name,
                            'requested' => $item['qty'],
                            'available' => $product->stock_quantity,
                        ];
                    }

                    return null;
                })
                ->filter()
                ->values();

            if ($stockErrors->isNotEmpty()) {
                return [
                    'success' => false,
                    'message' => 'Some items no longer have enough stock.',
                    'items' => $stockErrors,
                ];
            }

            $sequence = DailySequence::firstOrCreate(
                ['sequence_date' => $orderDate],
                ['last_number' => 0]
            );

            $sequence = DailySequence::whereKey($sequence->id)->lockForUpdate()->firstOrFail();
            $sequence->increment('last_number');
            $queue_number = $sequence->last_number;
            $paymentStatus = $request->payment_method === 'Cashless' ? 'pending' : 'unpaid';

            $order = Order::create([
                'queue_number'   => $queue_number,
                'order_date'      => $orderDate,
                'order_type'     => $request->order_type,
                'payment_method' => $request->payment_method,
                'payment_status' => $paymentStatus,
                'payment_reference' => $request->payment_reference,
                'customer_name'  => $request->customer_name ?? 'Guest',
                'tracking_code'  => $this->trackingCode(),
                'status'         => 'Pending',
                'total'          => 0,
            ]);

            $total = 0;
            foreach ($requestedItems as $item) {
                $product = $products->get($item['id']);
                $subtotal = (float) $product->price * $item['qty'];
                $total += $subtotal;

                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_price' => $product->price,
                    'product_image' => $product->image_url,
                    'category_name' => $product->category?->name,
                    'qty'        => $item['qty'],
                    'price'      => $product->price,
                    'subtotal'   => $subtotal,
                ]);

                $previousStock = (int) $product->stock_quantity;
                $product->forceFill([
                    'stock_quantity' => $previousStock - $item['qty'],
                ])->save();

                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'subtraction',
                    'quantity' => $item['qty'],
                    'previous_stock' => $previousStock,
                    'new_stock' => (int) $product->stock_quantity,
                    'reason' => 'Customer order stock deduction',
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                ]);
            }

            $order->update(['total' => $total]);

            return [
            'success' => true,
            'queue_number' => $queue_number,
            'order_id' => $order->id,
            'tracking_code' => $order->tracking_code,
            'tracking_url' => route('orders.track', $order->tracking_code),
            'total' => $total,
        ];
        });

        if (! $result['success']) {
            return response()->json($result, 422);
        }

        return response()->json([
            'success'      => true,
            'queue_number' => $result['queue_number'],
            'order_id'     => $result['order_id'],
            'tracking_code' => $result['tracking_code'],
            'tracking_url' => $result['tracking_url'],
            'total'        => $result['total'],
        ]);
    }

    private function trackingCode(): string
    {
        do {
            $code = Str::upper(Str::random(10));
        } while (Order::where('tracking_code', $code)->exists());

        return $code;
    }

    // Admin: list all orders with optional filter
    public function index(Request $request)
    {
        $query = Order::with('items.product')->latest();

        if ($request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $orders = $query->get();

        return response()->json($orders);
    }

    // Admin: update order status
    public function updateStatus(Request $request, Order $order)
{
    if ($request->status === 'Cancelled' && $order->status !== 'Cancelled') {
        DB::transaction(function () use ($order, $request) {
            $order->restoreStockItems();
            $order->markHandled($request->status);
        });
    } elseif (in_array($request->status, ['Served', 'Cancelled'], true)) {
        $order->markHandled($request->status);
    } else {
        $order->update([
            'status' => $request->status,
            'handled_at' => null,
            'handle_time_seconds' => null,
        ]);
    }

    return redirect()->route('admin.orders')->with('success', 'Order updated to ' . $request->status);
}
}
