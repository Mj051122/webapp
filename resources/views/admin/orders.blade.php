@extends('admin.layout')
@section('page-title', 'Active Queue')

@php
  $oldestPendingLabel = $summary['oldest_pending']
      ? $summary['oldest_pending']->diffForHumans(short: true, parts: 1)
      : 'No pending tickets';
  $oldestPendingIsLate = $summary['oldest_pending'] && $summary['oldest_pending']->diffInMinutes(now()) >= 10;

  $typeOptions = ['all' => 'All Types', 'Dine In' => 'Dine In', 'Take Out' => 'Take Out'];
  $paymentOptions = ['all' => 'All Payments', 'Cash' => 'Cash', 'Cashless' => 'Online Payment'];
  $statusMeta = [
      'Pending' => ['icon' => 'fa-bell', 'label' => 'New Orders', 'helper' => 'Send these to the kitchen'],
      'Preparing' => ['icon' => 'fa-fire-burner', 'label' => 'Preparing', 'helper' => 'Currently being made'],
      'Ready' => ['icon' => 'fa-circle-check', 'label' => 'Ready', 'helper' => 'Waiting to be served'],
  ];
@endphp

@section('content')

<div class="pos-orders" data-pos-orders>
  <section class="pos-hero">
    <div class="pos-hero-main">
      <span>Live POS Queue</span>
      <h1>Active Queue</h1>
      <p>Move each ticket from new order to kitchen prep to ready for service.</p>
    </div>
    <div class="pos-hero-stats" aria-label="Active order summary">
      <article>
        <span>Active</span>
        <strong data-active-count>{{ number_format($summary['active']) }}</strong>
      </article>
      <article>
        <span>Pending</span>
        <strong data-order-count="pending">{{ number_format($summary['pending']) }}</strong>
      </article>
      <article class="{{ $oldestPendingIsLate ? 'is-warning' : '' }}">
        <span>Oldest Pending</span>
        <strong>{{ $oldestPendingLabel }}</strong>
      </article>
    </div>
  </section>

  <section class="pos-filter-panel">
    <div>
      <span class="pos-section-kicker">Queue filters</span>
      <h2>Find active tickets</h2>
    </div>
    <form method="GET" action="{{ route('admin.orders') }}" class="pos-filters">
      <label class="pos-search">
        <i class="fas fa-magnifying-glass"></i>
        <input type="search" name="q" value="{{ $search }}" placeholder="Search queue, customer, or item">
      </label>
      <select name="type" aria-label="Order type">
        @foreach($typeOptions as $value => $label)
          <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
        @endforeach
      </select>
      <select name="payment" aria-label="Payment method">
        @foreach($paymentOptions as $value => $label)
          <option value="{{ $value }}" @selected($payment === $value)>{{ $label }}</option>
        @endforeach
      </select>
      <button type="submit" class="pos-button pos-button-primary">
        <i class="fas fa-filter"></i>
        Apply
      </button>
      <a href="{{ route('admin.orders') }}" class="pos-button pos-button-secondary">Reset</a>
      <button type="button" class="pos-icon-button" id="refreshOrders" aria-label="Refresh orders">
        <i class="fas fa-rotate-right"></i>
      </button>
    </form>
  </section>

  @if($summary['has_filters'])
    <div class="pos-active-filter">
      <span>{{ number_format($summary['visible_active']) }} matching active tickets</span>
      <a href="{{ route('admin.orders') }}">Clear filters</a>
    </div>
  @endif

  <div class="pos-feedback" id="orderFeedback" hidden></div>

  <section class="pos-board" aria-label="Active order workflow">
    @foreach($activeStatuses as $status)
      @php
        $orders = $orderColumns[$status];
        $statusKey = strtolower($status);
        $meta = $statusMeta[$status];
      @endphp
      <section class="pos-column pos-column-{{ $statusKey }}" data-order-column="{{ $status }}">
        <header class="pos-column-head">
          <div>
            <span><i class="fas {{ $meta['icon'] }}"></i>{{ $meta['label'] }}</span>
            <small>{{ $meta['helper'] }}</small>
          </div>
          <strong data-order-count="{{ $statusKey }}">{{ number_format($counts[$statusKey]) }}</strong>
        </header>

        <div class="pos-ticket-list" data-ticket-list>
          @foreach($orders as $order)
            @include('admin.orders._ticket', ['order' => $order])
          @endforeach
        </div>

        <div class="pos-empty" data-empty-state @if($orders->isNotEmpty()) hidden @endif>
          <i class="fas fa-clipboard-check"></i>
          <strong>No {{ strtolower($status) }} tickets</strong>
          <span>{{ $summary['has_filters'] ? 'No active ticket matches this filter.' : 'This lane is clear.' }}</span>
        </div>
      </section>
    @endforeach
  </section>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const board = document.querySelector('[data-pos-orders]');
  if (!board) return;

  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const feedback = document.getElementById('orderFeedback');
  const formatter = new Intl.NumberFormat('en-PH');

  const showFeedback = (message, type = 'success') => {
    if (!feedback) return;

    feedback.hidden = false;
    feedback.className = `pos-feedback is-${type}`;
    feedback.textContent = message;
    window.setTimeout(() => {
      feedback.hidden = true;
    }, 2800);
  };

  const updateSidebarPending = count => {
    const link = document.querySelector('.as-order-link');
    if (!link) return;

    let badge = link.querySelector('.as-pending-count');
    if (count > 0 && !badge) {
      badge = document.createElement('span');
      badge.className = 'as-pending-count';
      link.appendChild(badge);
    }

    if (badge) {
      badge.textContent = formatter.format(count);
      badge.hidden = count <= 0;
    }
  };

  const updateCounts = counts => {
    const active = Number(counts.pending || 0) + Number(counts.preparing || 0) + Number(counts.ready || 0);
    document.querySelectorAll('[data-active-count]').forEach(element => {
      element.textContent = formatter.format(active);
    });

    Object.entries(counts).forEach(([key, value]) => {
      document.querySelectorAll(`[data-order-count="${key}"]`).forEach(element => {
        element.textContent = formatter.format(Number(value || 0));
      });
    });

    updateSidebarPending(Number(counts.pending || 0));
  };

  const refreshEmptyStates = () => {
    document.querySelectorAll('[data-order-column]').forEach(column => {
      const emptyState = column.querySelector('[data-empty-state]');
      if (!emptyState) return;

      emptyState.hidden = column.querySelectorAll('[data-order-card]').length > 0;
    });
  };

  const createTicket = html => {
    const template = document.createElement('template');
    template.innerHTML = html.trim();
    return template.content.firstElementChild;
  };

  const insertTicket = (column, ticket) => {
    const list = column.querySelector('[data-ticket-list]');
    if (!list) return;

    const createdAt = Number(ticket.dataset.createdAt || 0);
    const nextTicket = Array.from(list.querySelectorAll('[data-order-card]'))
      .find(existing => Number(existing.dataset.createdAt || 0) > createdAt);

    if (nextTicket) {
      list.insertBefore(ticket, nextTicket);
    } else {
      list.appendChild(ticket);
    }
  };

  const applyTicketUpdate = payload => {
    const existingTicket = document.querySelector(`[data-order-card="${payload.order.id}"]`);
    existingTicket?.remove();

    if (!payload.is_terminal && payload.order_html) {
      const targetColumn = document.querySelector(`[data-order-column="${payload.target_status}"]`);
      const ticket = createTicket(payload.order_html);

      if (targetColumn && ticket) {
        insertTicket(targetColumn, ticket);
      }
    }

    refreshEmptyStates();
  };

  document.addEventListener('submit', event => {
    const form = event.target.closest('[data-status-form]');
    if (!form) return;

    event.preventDefault();

    const status = form.querySelector('input[name="status"]')?.value || '';
    const ticket = form.closest('[data-order-card]');
    const queueNumber = ticket?.querySelector('.pos-ticket-number')?.textContent?.trim() || 'this order';

    if (status === 'Cancelled' && !window.confirm(`Cancel ${queueNumber}? This restores stock and removes the ticket from the active queue.`)) {
      return;
    }

    const buttons = form.closest('.pos-ticket-actions')?.querySelectorAll('button') || [];
    buttons.forEach(button => {
      button.disabled = true;
    });

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrf,
      },
    })
      .then(response => {
        if (!response.ok) {
          throw new Error('Unable to update order.');
        }

        return response.json();
      })
      .then(payload => {
        updateCounts(payload.counts || {});
        applyTicketUpdate(payload);
        showFeedback(payload.message || 'Order updated.');
      })
      .catch(error => {
        buttons.forEach(button => {
          button.disabled = false;
        });
        showFeedback(error.message || 'Unable to update order.', 'error');
      });
  });

  document.getElementById('refreshOrders')?.addEventListener('click', () => {
    window.location.reload();
  });

  refreshEmptyStates();
});
</script>
@endpush
