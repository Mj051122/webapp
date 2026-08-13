<?php

namespace App\Http\Controllers;

use App\Models\Order;

class ReceiptController extends Controller
{
    public function show(Order $order)
    {
        $order->load(['items', 'servedBy']);

        return view('admin.receipts.show', compact('order'));
    }
}
