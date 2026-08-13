<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CashierController extends Controller
{
    public function index()
    {
        $orders = Order::with('items')
            ->where('status', 'Ready')
            ->orderBy('created_at')
            ->get();

        return view('admin.cashier.index', compact('orders'));
    }

    public function verifyPayment(Request $request, Order $order)
    {
        abort_unless(in_array($order->payment_status, ['unpaid', 'pending'], true), 422, 'Payment is already verified.');

        $data = $request->validate([
            'payment_reference' => 'nullable|string|max:255',
        ]);

        $order->update([
            'payment_status' => 'paid',
            'payment_reference' => $data['payment_reference'] ?? $order->payment_reference,
            'paid_at' => now(),
            'verified_by' => Auth::id(),
        ]);

        ActivityLogger::log('payment verified', 'Payment verified for order #' . str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) . '.', $order, $request);

        return redirect()
            ->route('admin.cashier')
            ->with('success', 'Payment verified successfully.');
    }
}
