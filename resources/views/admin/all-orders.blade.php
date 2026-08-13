@extends('admin.layout')
@section('page-title', 'Order History')

@php
  $money = fn ($value) => '&#8369;' . number_format((float) $value, 2);
  $formatSeconds = function (?int $seconds) {
      if (! $seconds) {
          return '-';
      }

      $minutes = intdiv($seconds, 60);
      $remainingSeconds = $seconds % 60;

      return $minutes . 'm ' . str_pad((string) $remainingSeconds, 2, '0', STR_PAD_LEFT) . 's';
  };
  $handleTimeClass = function (?int $seconds) {
      if ($seconds === null) {
          return 'unknown';
      }

      return match (true) {
          $seconds < 180 => 'fast',
          $seconds <= 600 => 'normal',
          $seconds <= 1800 => 'slow',
          default => 'critical',
      };
  };
  $formatFilterDate = function (?string $value) {
      if (! $value) {
          return null;
      }

      try {
          return \Carbon\Carbon::parse($value)->format('M j, Y');
      } catch (\Throwable) {
          return $value;
      }
  };
  $chipClass = fn (?string $value) => strtolower(str_replace(' ', '-', (string) $value));
  $finishedAt = fn ($order) => $order->handled_at ?? $order->updated_at;
  $avgHandleClass = $handleTimeClass($summary['avg_handle_time'] ?: null);
  $latestOrder = $summary['latest_order'] ?? null;
  $latestOrderFinishedAt = $latestOrder ? $finishedAt($latestOrder) : null;
  $activeRange = $range && isset($rangeOptions[$range]) && $from === $rangeOptions[$range]['from'] && $to === $rangeOptions[$range]['to']
      ? $range
      : null;
  $baseParams = [
      'q' => $search !== '' ? $search : null,
      'from' => $from ?: null,
      'to' => $to ?: null,
      'status' => $status !== 'all' ? $status : null,
      'type' => $type !== 'all' ? $type : null,
      'payment' => $payment !== 'all' ? $payment : null,
      'range' => $activeRange ?: null,
  ];
  $cleanParams = fn (array $overrides = []) => array_filter(array_merge($baseParams, $overrides), fn ($value) => $value !== null && $value !== '');
  $rangeUrl = fn (string $key) => route('admin.all-orders', $cleanParams([
      'from' => $rangeOptions[$key]['from'],
      'to' => $rangeOptions[$key]['to'],
      'range' => $key,
  ]));
  $activeFilters = array_values(array_filter([
      $search !== '' ? ['label' => 'Search', 'value' => $search, 'url' => route('admin.all-orders', $cleanParams(['q' => null]))] : null,
      $activeRange ? ['label' => 'Range', 'value' => $rangeOptions[$activeRange]['label'], 'url' => route('admin.all-orders', $cleanParams(['from' => null, 'to' => null, 'range' => null]))] : null,
      (! $activeRange && ($from || $to)) ? ['label' => 'Date', 'value' => trim(($formatFilterDate($from) ?? 'Any') . ' to ' . ($formatFilterDate($to) ?? 'Any')), 'url' => route('admin.all-orders', $cleanParams(['from' => null, 'to' => null, 'range' => null]))] : null,
      $status !== 'all' ? ['label' => 'Status', 'value' => $statusOptions[$status] ?? $status, 'url' => route('admin.all-orders', $cleanParams(['status' => null]))] : null,
      $type !== 'all' ? ['label' => 'Type', 'value' => $typeOptions[$type] ?? $type, 'url' => route('admin.all-orders', $cleanParams(['type' => null]))] : null,
      $payment !== 'all' ? ['label' => 'Payment', 'value' => $paymentOptions[$payment] ?? $payment, 'url' => route('admin.all-orders', $cleanParams(['payment' => null]))] : null,
  ]));
@endphp

@section('content')

<div class="history-ledger">
  <section class="history-hero" aria-labelledby="history-title">
    <div>
      <span class="history-eyebrow">Receipt ledger</span>
      <h3 id="history-title">Finished Tickets</h3>
      <p>Served tickets count as sales. Cancelled tickets stay visible for audit but never add to revenue.</p>
    </div>
    <div class="history-hero-meta">
      <span>{{ number_format($summary['total_count']) }} tickets in view</span>
      <strong>{{ $latestOrder ? '#' . str_pad((string) $latestOrder->queue_number, 3, '0', STR_PAD_LEFT) : '-' }}</strong>
      <small>{{ $latestOrderFinishedAt ? 'Latest ' . strtolower($latestOrder->status) . ' at ' . $latestOrderFinishedAt->format('M j, g:ia') : 'No finished tickets yet' }}</small>
    </div>
  </section>

  <section class="history-summary-grid" aria-label="History summary">
    <article class="history-summary-card is-revenue">
      <span>Served Revenue</span>
      <strong>{!! $money($summary['revenue']) !!}</strong>
      <small>Cancelled totals excluded</small>
    </article>
    <article class="history-summary-card">
      <span>Served Orders</span>
      <strong>{{ number_format($summary['served_count']) }}</strong>
      <small>Completed sales tickets</small>
    </article>
    <article class="history-summary-card is-handle handle-summary-{{ $avgHandleClass }}">
      <span>Avg Handle Time</span>
      <strong>{{ $formatSeconds($summary['avg_handle_time']) }}</strong>
      <small>{{ ucfirst($avgHandleClass) }} service pace</small>
    </article>
    <article class="history-summary-card is-cancelled">
      <span>Cancellations</span>
      <strong>{{ number_format($summary['cancelled_count']) }}</strong>
      <small>Voided tickets in this view</small>
    </article>
  </section>

  <section class="history-filter-panel" aria-label="Order history filters">
    <div class="history-panel-head">
      <div>
        <span>Lookup</span>
        <h3>Order History</h3>
      </div>
      <a href="{{ route('admin.orders') }}" class="history-board-link">
        <i class="fas fa-arrow-left"></i>
        Active board
      </a>
    </div>

    <div class="history-range-tabs" role="group" aria-label="Quick date range">
      @foreach($rangeOptions as $rangeKey => $option)
        <a href="{{ $rangeUrl($rangeKey) }}" class="history-range-tab {{ $activeRange === $rangeKey ? 'active' : '' }}">
          <strong>{{ $option['short'] }}</strong>
          <small>{{ $formatFilterDate($option['from']) }} to {{ $formatFilterDate($option['to']) }}</small>
        </a>
      @endforeach
    </div>

    <form method="GET" action="{{ route('admin.all-orders') }}" class="history-filters">
      <label class="history-search">
        <i class="fas fa-magnifying-glass"></i>
        <input type="search" name="q" value="{{ $search }}" placeholder="Search queue, customer, or item">
      </label>
      <label>
        <span>Status</span>
        <select name="status">
          @foreach($statusOptions as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($status === $optionValue)>{{ $optionLabel }}</option>
          @endforeach
        </select>
      </label>
      <label>
        <span>Type</span>
        <select name="type">
          @foreach($typeOptions as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($type === $optionValue)>{{ $optionLabel }}</option>
          @endforeach
        </select>
      </label>
      <label>
        <span>Payment</span>
        <select name="payment">
          @foreach($paymentOptions as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($payment === $optionValue)>{{ $optionLabel }}</option>
          @endforeach
        </select>
      </label>
      <label>
        <span>From</span>
        <input type="date" name="from" value="{{ $from }}">
      </label>
      <label>
        <span>To</span>
        <input type="date" name="to" value="{{ $to }}">
      </label>
      <button type="submit" class="history-primary-button">
        <i class="fas fa-filter"></i>
        Apply
      </button>
      <a href="{{ route('admin.all-orders') }}" class="history-secondary-button">Reset</a>
    </form>

    @if(count($activeFilters) > 0)
      <div class="history-active-filters" aria-label="Active filters">
        <span>Active filters</span>
        @foreach($activeFilters as $activeFilter)
          <a href="{{ $activeFilter['url'] }}">
            <strong>{{ $activeFilter['label'] }}:</strong>
            {{ $activeFilter['value'] }}
            <i class="fas fa-xmark"></i>
          </a>
        @endforeach
      </div>
    @endif
  </section>

  <section class="history-results" aria-label="Receipt ledger results">
    @forelse($ordersByDate as $date => $dayOrders)
      @php
        $dayId = 'history-day-' . str_replace('-', '', $date);
        $dayOpen = false;
        $dayRevenue = $dayOrders->where('status', 'Served')->sum('total');
        $dayServed = $dayOrders->where('status', 'Served')->count();
        $dayCancelled = $dayOrders->where('status', 'Cancelled')->count();
      @endphp
      <div class="history-day-group {{ $dayOpen ? 'is-open' : 'is-collapsed' }}" data-history-day-group="{{ $dayId }}">
        <header class="history-day-head">
          <button
            type="button"
            class="history-day-toggle"
            data-history-day-toggle="{{ $dayId }}"
            aria-expanded="{{ $dayOpen ? 'true' : 'false' }}"
            aria-controls="{{ $dayId }}"
          >
            <i class="fas fa-chevron-down" aria-hidden="true"></i>
            <span class="history-day-title">
              <span class="history-day-weekday">{{ \Carbon\Carbon::parse($date)->format('l') }}</span>
              <h4>{{ \Carbon\Carbon::parse($date)->format('M j, Y') }}</h4>
            </span>
          </button>
          <div class="history-day-stats">
            <strong>{{ number_format($dayOrders->count()) }} ticket{{ $dayOrders->count() === 1 ? '' : 's' }}</strong>
            <span>{{ number_format($dayServed) }} served</span>
            <span>{!! $money($dayRevenue) !!}</span>
            @if($dayCancelled > 0)
              <span class="is-cancelled">{{ number_format($dayCancelled) }} voided</span>
            @endif
          </div>
        </header>

        <div class="history-receipts" id="{{ $dayId }}" {{ $dayOpen ? '' : 'hidden' }}>
          @foreach($dayOrders as $order)
            @php
              $orderFinishedAt = $finishedAt($order);
              $isCancelled = $order->status === 'Cancelled';
              $statusKey = $chipClass($order->status);
              $handleClass = $handleTimeClass($order->handle_time_seconds);
              $itemsSummary = $order->items
                  ->map(fn ($item) => $item->displayName() . ' x' . $item->qty)
                  ->take(2)
                  ->implode(', ');
              $remainingItems = max(0, $order->items->count() - 2);
              $detailId = 'history-detail-' . $order->id;
            @endphp

            <article class="history-receipt is-{{ $statusKey }}" data-history-row="{{ $order->id }}" role="button" tabindex="0" aria-expanded="false" aria-controls="{{ $detailId }}">
              <button type="button" class="history-expand" data-history-toggle="{{ $order->id }}" aria-label="Toggle receipt #{{ str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) }}">
                <i class="fas fa-chevron-right"></i>
              </button>

              <div class="history-ticket-main">
                <span class="history-ticket-number">#{{ str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) }}</span>
                <span class="history-status-pill is-{{ $statusKey }}">{{ $order->status }}</span>
              </div>

              <div class="history-customer-block">
                <strong>{{ $order->customer_name ?: 'Guest' }}</strong>
                <span>
                  {{ $itemsSummary ?: 'No items recorded' }}
                  @if($remainingItems > 0)
                    +{{ $remainingItems }} more
                  @endif
                </span>
              </div>

              <div class="history-chip-stack">
                <span class="history-chip is-{{ $chipClass($order->order_type) }}">{{ $order->order_type }}</span>
                <span class="history-chip is-{{ $chipClass($order->payment_method) }}">{{ $paymentOptions[$order->payment_method] ?? $order->payment_method }}</span>
              </div>

              <div class="history-time-block">
                <span>{{ $isCancelled ? 'Cancelled' : 'Served' }}</span>
                <strong>{{ $orderFinishedAt->format('g:ia') }}</strong>
                <small>{{ $orderFinishedAt->format('M j') }}</small>
              </div>

              <div class="history-handle-block">
                <span>Handle</span>
                <strong class="history-handle-time is-{{ $handleClass }}">{{ $order->handle_time ?? '-' }}</strong>
              </div>

              <div class="history-total-block">
                <span>{{ $isCancelled ? 'Voided Total' : 'Sale Total' }}</span>
                <strong class="history-total {{ $isCancelled ? 'is-voided' : '' }}">{!! $money($order->total) !!}</strong>
              </div>
            </article>

            <div class="history-detail" id="{{ $detailId }}" data-history-detail="{{ $order->id }}" hidden>
              <div class="history-detail-items">
                <h5>Receipt Items</h5>
                @forelse($order->items as $item)
                  <div>
                    <span>{{ $item->displayName() }}</span>
                    <small>x{{ $item->qty }} at {!! $money($item->displayPrice()) !!}</small>
                    <strong>{!! $money($item->subtotal) !!}</strong>
                  </div>
                @empty
                  <p>No items were saved for this ticket.</p>
                @endforelse
              </div>

              <div class="history-detail-meta">
                <div><span>Created</span><strong>{{ $order->created_at->format('M j, Y g:ia') }}</strong></div>
                <div><span>Finished</span><strong>{{ $orderFinishedAt->format('M j, Y g:ia') }}</strong></div>
                <div><span>Status</span><strong>{{ $order->status }}</strong></div>
                <div><span>Order Type</span><strong>{{ $order->order_type }}</strong></div>
                <div><span>Payment</span><strong>{{ $paymentOptions[$order->payment_method] ?? $order->payment_method }}</strong></div>
                <div><span>Handle Time</span><strong>{{ $order->handle_time ?? '-' }}</strong></div>
                <div><span>Subtotal</span><strong>{!! $money($order->total) !!}</strong></div>
                <div><span>Total</span><strong class="{{ $isCancelled ? 'is-voided' : '' }}">{!! $money($order->total) !!}</strong></div>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    @empty
      <div class="history-empty">
        <i class="fas fa-inbox"></i>
        <h4>No history tickets match these filters.</h4>
        <p>Try clearing filters, widening the date range, or checking the active board.</p>
        <a href="{{ route('admin.all-orders') }}">Clear filters</a>
      </div>
    @endforelse

    <div class="history-pagination">
      {{ $orders->links() }}
    </div>
  </section>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const setDayExpandedState = (id, expanded) => {
    const group = document.querySelector(`[data-history-day-group="${id}"]`);
    const panel = document.getElementById(id);
    const toggle = document.querySelector(`[data-history-day-toggle="${id}"]`);

    if (!group || !panel || !toggle) return;

    panel.hidden = !expanded;
    group.classList.toggle('is-open', expanded);
    group.classList.toggle('is-collapsed', !expanded);
    toggle.setAttribute('aria-expanded', String(expanded));
  };

  const setExpandedState = (id, expanded) => {
    const detail = document.querySelector(`[data-history-detail="${id}"]`);
    const row = document.querySelector(`[data-history-row="${id}"]`);
    const toggle = document.querySelector(`[data-history-toggle="${id}"]`);

    if (!detail || !row) return;

    detail.hidden = !expanded;
    detail.classList.toggle('is-open', expanded);
    row.classList.toggle('is-expanded', expanded);
    row.setAttribute('aria-expanded', String(expanded));
    toggle?.classList.toggle('is-open', expanded);
  };

  const toggleHistoryDetail = id => {
    const detail = document.querySelector(`[data-history-detail="${id}"]`);
    if (!detail) return;

    setExpandedState(id, detail.hidden);
  };

  document.addEventListener('click', event => {
    const dayToggle = event.target.closest('[data-history-day-toggle]');
    if (dayToggle) {
      const panel = document.getElementById(dayToggle.dataset.historyDayToggle);
      if (panel) {
        setDayExpandedState(dayToggle.dataset.historyDayToggle, panel.hidden);
      }
      return;
    }

    const toggle = event.target.closest('[data-history-toggle]');
    if (toggle) {
      event.stopPropagation();
      toggleHistoryDetail(toggle.dataset.historyToggle);
      return;
    }

    const row = event.target.closest('[data-history-row]');
    if (!row || event.target.closest('a, button, input, select, label')) return;

    toggleHistoryDetail(row.dataset.historyRow);
  });

  document.addEventListener('keydown', event => {
    const row = event.target.closest('[data-history-row]');
    if (!row || !['Enter', ' '].includes(event.key)) return;

    event.preventDefault();
    toggleHistoryDetail(row.dataset.historyRow);
  });
});
</script>
@endpush
