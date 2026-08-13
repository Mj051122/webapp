<?php

namespace App\Http\Controllers;

use App\Models\Order;

class TrackingController extends Controller
{
    public function show(string $code)
    {
        $order = Order::with('items')
            ->where('tracking_code', $code)
            ->firstOrFail();

        return view('customer.track-order', compact('order'));
    }
}
