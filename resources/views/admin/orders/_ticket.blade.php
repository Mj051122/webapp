@php
  $money = fn ($value) => '&#8369;' . number_format((float) $value, 2);
  $nextStatus = match ($order->status) {
      'Pending' => 'Preparing',
      'Preparing' => 'Ready',
      'Ready' => 'Served',
      default => null,
  };
  $actionLabel = match ($nextStatus) {
      'Preparing' => 'Start Preparing',
      'Ready' => 'Mark Ready',
      'Served' => 'Serve Order',
      default => $nextStatus,
  };
  $statusKey = strtolower($order->status);
  $elapsedMinutes = $order->created_at->diffInMinutes(now());
  $elapsedMinutesLabel = number_format((float) $elapsedMinutes, 2);
  $needsAttention = $elapsedMinutes >= 10;
  $chipClass = fn (?string $value) => strtolower(str_replace(' ', '-', (string) $value));
  $canAdvance = match ($nextStatus) {
      'Preparing', 'Ready' => auth()->user()?->can('update order status') ?? false,
      'Served' => auth()->user()?->can('serve orders') ?? false,
      default => false,
  };
  $canCancel = auth()->user()?->can('cancel orders') ?? false;
@endphp

<article
  class="pos-ticket pos-ticket-{{ $statusKey }} {{ $needsAttention ? 'is-late' : '' }}"
  data-order-card="{{ $order->id }}"
  data-created-at="{{ $order->created_at->timestamp }}"
>
  <header class="pos-ticket-head">
    <div>
      <strong class="pos-ticket-number">#{{ str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) }}</strong>
      <span>{{ $order->customer_name ?: 'Guest' }}</span>
    </div>
    <span class="pos-ticket-status">{{ $order->status }}</span>
  </header>

  <div class="pos-ticket-meta">
    <span><i class="fas fa-clock"></i>{{ $order->created_at->diffForHumans(short: true, parts: 1) }}</span>
    <span class="{{ $needsAttention ? 'is-warning' : '' }}"><i class="fas fa-hourglass-half"></i>{{ $elapsedMinutesLabel }}m</span>
  </div>

  <div class="pos-ticket-chips">
    <span class="pos-chip pos-chip-{{ $chipClass($order->order_type) }}">{{ $order->order_type }}</span>
    <span class="pos-chip pos-chip-{{ $chipClass($order->payment_method) }}">{{ $order->payment_method === 'Cashless' ? 'Online Payment' : $order->payment_method }}</span>
  </div>

  <div class="pos-ticket-items">
    @forelse($order->items as $item)
      <div>
        <span>{{ $item->displayName() }}</span>
        <strong>x{{ $item->qty }}</strong>
      </div>
    @empty
      <div>
        <span>No items recorded</span>
        <strong>-</strong>
      </div>
    @endforelse
  </div>

  <footer class="pos-ticket-footer">
    <div>
      <span>Total</span>
      <strong>{!! $money($order->total) !!}</strong>
    </div>
    <div class="pos-ticket-actions">
      @if($nextStatus && $canAdvance)
        <form method="POST" action="{{ route('admin.orders.status', $order) }}" data-status-form>
          @csrf
          @method('PATCH')
          <input type="hidden" name="status" value="{{ $nextStatus }}">
          <button type="submit" class="pos-ticket-primary">{{ $actionLabel }}</button>
        </form>
      @endif

      @if($canCancel)
        <form method="POST" action="{{ route('admin.orders.status', $order) }}" data-status-form>
          @csrf
          @method('PATCH')
          <input type="hidden" name="status" value="Cancelled">
          <button type="submit" class="pos-ticket-danger">Cancel</button>
        </form>
      @endif
    </div>
  </footer>
</article>
