<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>HIGH STREAK Receipt #{{ str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) }}</title>
  @include('partials.favicon')
  <style>
    body { font-family: Arial, sans-serif; color: #111; margin: 0; background: #f4f6fa; }
    .receipt { width: 320px; margin: 24px auto; background: #fff; padding: 18px; border: 1px solid #ddd; }
    .brand { text-align: center; font-weight: 900; font-size: 24px; letter-spacing: 1px; }
    .brand span { color: #BD114A; }
    .muted { color: #555; font-size: 12px; }
    .center { text-align: center; }
    .row { display: flex; justify-content: space-between; gap: 12px; margin: 5px 0; font-size: 13px; }
    .items { border-top: 1px dashed #aaa; border-bottom: 1px dashed #aaa; margin: 12px 0; padding: 8px 0; }
    .item { margin-bottom: 8px; }
    .total { font-weight: 900; font-size: 17px; }
    .print { display: block; width: 320px; margin: 0 auto 24px; padding: 10px; background: #BD114A; color: white; border: 0; border-radius: 6px; cursor: pointer; }
    @media print {
      body { background: white; }
      .receipt { margin: 0; border: 0; width: auto; }
      .print { display: none; }
    }
  </style>
</head>
<body>
  <div class="receipt">
    <div class="brand"><span>HIGH</span> STREAK</div>
    <p class="center muted">Restaurant POS Receipt</p>
    <div class="row"><span>Queue</span><strong>#{{ str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) }}</strong></div>
    <div class="row"><span>Date</span><strong>{{ $order->created_at->format('M j, Y g:ia') }}</strong></div>
    <div class="row"><span>Type</span><strong>{{ $order->order_type }}</strong></div>
    <div class="row"><span>Customer</span><strong>{{ $order->customer_name ?: 'Guest' }}</strong></div>
    <div class="row"><span>Payment</span><strong>{{ $order->payment_method }} / {{ ucfirst($order->payment_status) }}</strong></div>
    <div class="row"><span>Served By</span><strong>{{ $order->servedBy?->name ?? '-' }}</strong></div>

    <div class="items">
      @foreach($order->items as $item)
        <div class="item">
          <div>{{ $item->displayName() }}</div>
          <div class="row"><span>{{ $item->qty }} x &#8369;{{ number_format($item->displayPrice(), 2) }}</span><strong>&#8369;{{ number_format((float) $item->subtotal, 2) }}</strong></div>
        </div>
      @endforeach
    </div>

    <div class="row total"><span>Total</span><span>&#8369;{{ number_format((float) $order->total, 2) }}</span></div>
    <p class="center muted">Thank you for choosing HIGH STREAK.</p>
  </div>
  <button class="print" onclick="window.print()">Print Receipt</button>
</body>
</html>
