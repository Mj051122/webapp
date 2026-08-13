@extends('admin.layout')
@section('page-title', 'Stock Movements')

@section('content')
<section class="history-filter-panel" aria-label="Stock movement filters">
  <form method="GET" action="{{ route('admin.stock-movements.index') }}" class="history-filters">
    <label class="history-search">
      <i class="fas fa-magnifying-glass"></i>
      <input type="search" name="q" value="{{ $search }}" placeholder="Search product or reason">
    </label>
    <label>
      <span>Product</span>
      <select name="product">
        <option value="all">All Products</option>
        @foreach($products as $product)
          <option value="{{ $product->id }}" @selected((string) $productId === (string) $product->id)>{{ $product->name }}</option>
        @endforeach
      </select>
    </label>
    <label>
      <span>Type</span>
      <select name="type">
        <option value="all">All Types</option>
        @foreach($types as $typeOption)
          <option value="{{ $typeOption }}" @selected($type === $typeOption)>{{ ucfirst($typeOption) }}</option>
        @endforeach
      </select>
    </label>
    <button type="submit" class="history-primary-button"><i class="fas fa-filter"></i> Apply</button>
    <a href="{{ route('admin.stock-movements.index') }}" class="history-secondary-button">Reset</a>
  </form>
</section>

<div class="products-table-wrap">
  <table class="data-table">
    <thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Qty</th><th>Stock</th><th>Reason</th><th>By</th></tr></thead>
    <tbody>
      @forelse($movements as $movement)
        <tr>
          <td>{{ $movement->created_at->format('M j, Y g:ia') }}</td>
          <td>{{ $movement->product?->name ?? 'Deleted product' }}</td>
          <td><span class="badge badge-gray">{{ strtoupper($movement->type) }}</span></td>
          <td>{{ number_format($movement->quantity) }}</td>
          <td>{{ number_format($movement->previous_stock) }} &rarr; {{ number_format($movement->new_stock) }}</td>
          <td>{{ $movement->reason }}</td>
          <td>{{ $movement->creator?->name ?? 'System' }}</td>
        </tr>
      @empty
        <tr><td colspan="7" style="text-align:center;padding:40px;color:#bbb">No stock movements found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

<div class="history-pagination">{{ $movements->links() }}</div>
@endsection
