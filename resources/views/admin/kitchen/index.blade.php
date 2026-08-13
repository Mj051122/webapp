@extends('admin.layout')
@section('page-title', 'Kitchen Board')

@section('content')
@php
  $meta = [
      'Pending' => ['title' => 'Pending Orders', 'next' => 'Preparing', 'label' => 'Start Preparing'],
      'Preparing' => ['title' => 'Preparing', 'next' => 'Ready', 'label' => 'Mark Ready'],
      'Ready' => ['title' => 'Ready', 'next' => null, 'label' => null],
  ];
@endphp

<section class="pos-board" aria-label="Kitchen order workflow">
  @foreach($statuses as $status)
    <section class="pos-column pos-column-{{ strtolower($status) }}">
      <header class="pos-column-head">
        <div>
          <span>{{ $meta[$status]['title'] }}</span>
          <small>{{ $status === 'Ready' ? 'Waiting for cashier/service' : 'Kitchen action queue' }}</small>
        </div>
        <strong>{{ number_format(($orders[$status] ?? collect())->count()) }}</strong>
      </header>

      <div class="pos-ticket-list">
        @forelse(($orders[$status] ?? collect()) as $order)
          <article class="pos-ticket pos-ticket-{{ strtolower($status) }}">
            <header class="pos-ticket-head">
              <div>
                <strong class="pos-ticket-number">#{{ str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) }}</strong>
                <span>{{ $order->order_type }}</span>
              </div>
              <span class="pos-ticket-status">{{ $order->status }}</span>
            </header>

            <div class="pos-ticket-items">
              @foreach($order->items as $item)
                <div>
                  <span>{{ $item->displayName() }}</span>
                  <strong>x{{ $item->qty }}</strong>
                </div>
              @endforeach
            </div>

            @if($meta[$status]['next'])
              <footer class="pos-ticket-footer">
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="pos-ticket-actions">
                  @csrf
                  @method('PATCH')
                  <input type="hidden" name="status" value="{{ $meta[$status]['next'] }}">
                  <button type="submit" class="pos-ticket-primary">{{ $meta[$status]['label'] }}</button>
                </form>
              </footer>
            @endif
          </article>
        @empty
          <div class="pos-empty">
            <i class="fas fa-clipboard-check"></i>
            <strong>No {{ strtolower($status) }} orders</strong>
            <span>This lane is clear.</span>
          </div>
        @endforelse
      </div>
    </section>
  @endforeach
</section>
@endsection
