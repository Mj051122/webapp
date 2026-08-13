  <!DOCTYPE html>
  <html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order - HIGH STREAK</title>
    @include('partials.favicon')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;600;700;800;900&family=Poppins:wght@600;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/customer.css') }}">
  </head>
  <body>
    @php
      $steps = [
          'Pending' => 'Order Received',
          'Preparing' => 'Preparing',
          'Ready' => 'Ready',
          'Served' => 'Served',
      ];
      $statusOrder = ['Pending' => 1, 'Preparing' => 2, 'Ready' => 3, 'Served' => 4, 'Cancelled' => 4];
      $currentRank = $statusOrder[$order->status] ?? 1;
    @endphp
    <section class="success-wrap">
      <div class="success-box" style="max-width:640px">
        <a class="brand-logo brand-logo-light" href="{{ route('home') }}" style="justify-content:center;margin-bottom:18px"><span class="accent">HIGH</span>&nbsp;STREAK</a>
        <h1>Order #{{ str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) }}</h1>
        <p class="success-sub">{{ $order->order_type }} · {{ $order->payment_method }} · {{ ucfirst($order->payment_status) }}</p>
        <div class="success-info">
          <div class="sinfo"><i class="fas fa-clock"></i><small>Status</small><strong>{{ $order->status }}</strong></div>
          <div class="sinfo"><i class="fas fa-hourglass-half"></i><small>Estimated Wait</small><strong>{{ $order->status === 'Ready' ? 'Ready now' : '5-15 min' }}</strong></div>
          <div class="sinfo"><i class="fas fa-calendar"></i><small>Created</small><strong>{{ $order->created_at->format('g:ia') }}</strong></div>
        </div>
        <div class="review-card" style="text-align:left">
          <h2 style="font-size:1.2rem;margin-bottom:12px">Status Timeline</h2>
          @if($order->status === 'Cancelled')
            <div class="admin-alert admin-alert-error"><i class="fas fa-circle-exclamation"></i><span>This order has been cancelled.</span></div>
          @endif
          @foreach($steps as $status => $label)
            <div class="ri-row">
              <div class="ri-left">
                <div class="ri-img"><i class="fas {{ $currentRank >= ($statusOrder[$status] ?? 1) ? 'fa-check' : 'fa-circle' }}"></i></div>
                <div><div class="ri-name">{{ $label }}</div><div class="ri-qty">{{ $status === $order->status ? 'Current step' : ' ' }}</div></div>
              </div>
            </div>
          @endforeach
          <h2 style="font-size:1.2rem;margin:20px 0 12px">Items</h2>
          @foreach($order->items as $item)
            <div class="ri-row">
              <div class="ri-left"><div><div class="ri-name">{{ $item->displayName() }}</div><div class="ri-qty">x{{ $item->qty }}</div></div></div>
              <div class="ri-price">&#8369;{{ number_format((float) $item->subtotal, 2) }}</div>
            </div>
          @endforeach
        </div>
        <a href="{{ route('home') }}" class="btn btn-yellow btn-lg btn-block" style="margin-top:18px"><i class="fas fa-home"></i> Back to Store</a>
      </div>
    </section>
  </body>
  </html>
