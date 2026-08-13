@extends('admin.layout')
@section('page-title', 'Cashier Panel')

@php $money = fn ($value) => '&#8369;' . number_format((float) $value, 2); @endphp

@section('content')

@if (session('success'))
  <div class="admin-alert admin-alert-success"><i class="fas fa-check-circle"></i><span>{{ session('success') }}</span></div>
@endif

@if ($errors->any())
  <div class="admin-alert admin-alert-error">
    <i class="fas fa-circle-exclamation"></i>
    <div>
      <strong>Please check this cashier action.</strong>
      <ul>
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  </div>
@endif

<div class="products-table-wrap">
  <table class="data-table">
    <thead>
      <tr><th>Queue</th><th>Customer</th><th>Payment</th><th>Status</th><th>Total</th><th>Actions</th></tr>
    </thead>
    <tbody>
      @forelse($orders as $order)
        <tr>
          <td><strong>#{{ str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) }}</strong></td>
          <td>
            <div style="font-weight:700">{{ $order->customer_name ?: 'Guest' }}</div>
            <div style="font-size:.75rem;color:#999">{{ $order->items->map(fn ($item) => $item->displayName() . ' x' . $item->qty)->take(2)->implode(', ') }}</div>
          </td>
          <td>{{ $order->payment_method }} @if($order->payment_reference)<br><small>{{ $order->payment_reference }}</small>@endif</td>
          <td><span class="badge badge-{{ $order->payment_status === 'paid' ? 'green' : 'orange' }}">{{ strtoupper($order->payment_status) }}</span></td>
          <td><strong>{!! $money($order->total) !!}</strong></td>
          <td>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
              @if($order->payment_status !== 'paid')
                <form method="POST" action="{{ route('admin.orders.payment', $order) }}" style="display:flex;gap:6px">
                  @csrf
                  @method('PATCH')
                  <input type="text" name="payment_reference" placeholder="Reference" value="{{ $order->payment_reference }}" style="max-width:130px;padding:7px;border:1px solid #e5e7eb;border-radius:8px">
                  <button type="submit" class="btn btn-outline btn-sm">Verify</button>
                </form>
              @endif
              <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="Served">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-check"></i> Mark Served</button>
              </form>
              @can('print receipts')
                <a href="{{ route('admin.orders.receipt', $order) }}" class="btn btn-outline btn-sm" target="_blank"><i class="fas fa-print"></i></a>
              @endcan
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" style="text-align:center;padding:40px;color:#bbb">No ready orders for cashier action.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
