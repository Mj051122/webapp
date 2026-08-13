<?php

namespace App\Http\Controllers;

use App\Models\Order;

class KitchenController extends Controller
{
    public function index()
    {
        $statuses = ['Pending', 'Preparing', 'Ready'];
        $orders = Order::with('items')
            ->whereIn('status', $statuses)
            ->orderBy('created_at')
            ->get()
            ->groupBy('status');

        return view('admin.kitchen.index', compact('orders', 'statuses'));
    }
}
