@extends('admin.layout')
@section('page-title', 'Dashboard')

@php
  $money = fn ($value) => '&#8369;' . number_format((float) $value, 2);
  $number = fn ($value) => number_format((float) $value);
  $duration = function ($seconds) {
      $seconds = (int) $seconds;

      if ($seconds <= 0) {
          return '-';
      }

      return intdiv($seconds, 60) . 'm ' . str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT) . 's';
  };
  $kpis = [
      ['key' => 'revenue', 'label' => 'Revenue', 'value' => $money($stats['revenue'])],
      ['key' => 'total_orders', 'label' => 'Total Orders', 'value' => $number($stats['total_orders'])],
      ['key' => 'served_orders', 'label' => 'Served Orders', 'value' => $number($stats['served_orders'])],
      ['key' => 'cancelled_orders', 'label' => 'Cancelled Orders', 'value' => $number($stats['cancelled_orders'])],
      ['key' => 'avg_order_value', 'label' => 'Avg Order Value', 'value' => $money($stats['avg_order_value'])],
      ['key' => 'avg_handle_time', 'label' => 'Avg Handle Time', 'value' => $duration($stats['avg_handle_time'])],
      ['key' => 'low_stock_products', 'label' => 'Low Stock Products', 'value' => $number($stats['low_stock_products'])],
  ];
  $dashboardPayload = compact('activeRange', 'rangeLabel', 'periodLabel', 'periodOffset', 'stats', 'changes', 'analytics');
@endphp

@section('content')

<div class="dash-compact" data-active-range="{{ $activeRange }}" data-period-offset="{{ $periodOffset }}">
  <section class="kpi-grid">
    @foreach($kpis as $kpi)
      <article class="kpi-card {{ $kpi['key'] === 'revenue' ? 'is-primary' : '' }}" data-kpi="{{ $kpi['key'] }}">
        <div class="kpi-label">{{ $kpi['label'] }}</div>
        <div class="kpi-value">{!! $kpi['value'] !!}</div>
        <div class="kpi-change">
          <span class="kpi-badge {{ $changes[$kpi['key']]['direction'] === 'up' ? 'badge-up' : ($changes[$kpi['key']]['direction'] === 'down' ? 'badge-dn' : 'badge-neutral') }}">
            {{ $changes[$kpi['key']]['display'] }}
          </span>
          <small>{{ $rangeLabel }}</small>
        </div>
      </article>
    @endforeach
  </section>

  <section class="dash-grid">
    <article class="dash-card dash-card-chart">
      <div class="dash-card-head">
        <div>
          <span>Revenue trend</span>
          <h4>Revenue and Orders</h4>
        </div>
        <div class="chart-period-controls">
          <div class="period-jump" aria-label="Move dashboard period">
            <button type="button" class="period-nav" data-step="-1" aria-label="Previous period">
              <span aria-hidden="true">&lt;</span>
            </button>
            <span class="period-label" id="dashboardPeriodLabel">{{ $periodLabel }}</span>
            <button type="button" class="period-nav" data-step="1" aria-label="Next period" {{ $periodOffset >= 0 ? 'disabled' : '' }}>
              <span aria-hidden="true">&gt;</span>
            </button>
          </div>
          <div class="range-tabs" role="group" aria-label="Dashboard time range">
            @foreach(['1d' => '1D', '1w' => '1W', '2w' => '2W', '3w' => '3W', '4w' => '4W', '1m' => '1M', '1y' => '1Y'] as $range => $label)
              <button type="button" class="range-tab {{ $activeRange === $range ? 'active' : '' }}" data-range="{{ $range }}">
                {{ $label }}
              </button>
            @endforeach
          </div>
        </div>
      </div>
      <div class="dash-chart tall">
        <canvas id="revenueOrdersChart"></canvas>
      </div>
      <div class="trend-summary-grid" id="revenueTrendSummary"></div>
    </article>

    <article class="dash-card">
      <div class="dash-card-head">
        <div>
          <span>Queue health</span>
          <h4>Order Status</h4>
        </div>
      </div>
      <div class="dash-chart compact">
        <canvas id="statusChart"></canvas>
      </div>
      <div class="dash-legend" id="statusLegend"></div>
    </article>

    <article class="dash-card">
      <div class="dash-card-head">
        <div>
          <span>Checkout mix</span>
          <h4>Service and Payment</h4>
        </div>
      </div>
      <div class="mix-grid">
        <div class="mix-panel">
          <div class="mix-panel-title">Service</div>
          <div class="dash-chart mini"><canvas id="serviceMixChart"></canvas></div>
          <div class="dash-legend mix-legend" id="serviceMixLegend"></div>
        </div>
        <div class="mix-panel">
          <div class="mix-panel-title">Payment</div>
          <div class="dash-chart mini"><canvas id="paymentMixChart"></canvas></div>
          <div class="dash-legend mix-legend" id="paymentMixLegend"></div>
        </div>
      </div>
    </article>
  </section>

  <section class="dash-lower-grid">
    <article class="dash-card">
      <div class="dash-card-head">
        <div>
          <span>Live operations</span>
          <h4>Active Order Queue</h4>
        </div>
        <strong id="pendingNow">{{ number_format($stats['pending_orders']) }} pending</strong>
      </div>
      <div class="live-queue-wrap">
        <table class="live-queue-table">
          <thead>
            <tr>
              <th>Order</th>
              <th>Items</th>
              <th>Type</th>
              <th>Payment</th>
              <th>Elapsed</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody id="liveQueueBody"></tbody>
        </table>
      </div>
    </article>

    <div class="dash-side-stack">
      <article class="dash-card">
        <div class="dash-card-head">
          <div>
            <span>Menu velocity</span>
            <h4>Top Selling Products</h4>
          </div>
        </div>
        <div class="compact-products" id="topProductsList"></div>
      </article>

      <article class="dash-card">
        <div class="dash-card-head">
          <div>
            <span>Kitchen speed</span>
            <h4>Handle Time</h4>
          </div>
        </div>
        <div class="dash-chart short">
          <canvas id="handleTimeChart"></canvas>
        </div>
      </article>
    </div>
  </section>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const dashboardEndpoint = @json(route('admin.dashboard.range'));
  const initialPayload = {{ \Illuminate\Support\Js::from($dashboardPayload) }};

  const state = {
    activeRange: initialPayload.activeRange,
    periodOffset: initialPayload.periodOffset || 0,
    debounceTimer: null,
    charts: {},
  };

  const colors = {
    coral: '#BD114A',
    dark: '#202436',
    dineIn: '#BD114A',
    takeOut: '#F5C542',
    takeOutText: '#8a6200',
    green: '#16a34a',
    red: '#dc2626',
    amber: '#d97706',
    blue: '#2f6fb3',
    gray: '#6b7280',
    softGray: '#e5e7eb',
  };

  const money = value => new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
  }).format(Number(value || 0));

  const number = value => new Intl.NumberFormat('en-PH').format(Number(value || 0));
  const fallbackProductImage = 'https://cdn-icons-png.flaticon.com/512/3075/3075977.png';
  const duration = value => {
    const seconds = Number(value || 0);
    if (seconds <= 0) return '-';
    return `${Math.floor(seconds / 60)}m ${String(Math.floor(seconds % 60)).padStart(2, '0')}s`;
  };
  const hasData = values => values.some(value => Number(value) > 0);
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;',
  }[char]));

  const chartBase = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false },
      tooltip: {
        backgroundColor: '#1a1a2e',
        borderColor: '#303349',
        borderWidth: 1,
        padding: 10,
      },
    },
    scales: {
      x: {
        grid: { display: false },
        ticks: { color: '#7b8492', font: { size: 10, weight: 700 } },
      },
      y: {
        beginAtZero: true,
        grid: { color: '#edf0f3' },
        ticks: { color: '#7b8492', font: { size: 10 }, precision: 0 },
      },
    },
  };

  const updateKpis = payload => {
    const formatters = {
      revenue: money,
      total_orders: number,
      served_orders: number,
      cancelled_orders: number,
      avg_order_value: money,
      avg_handle_time: duration,
      low_stock_products: number,
    };

    Object.entries(formatters).forEach(([key, formatter]) => {
      const card = document.querySelector(`[data-kpi="${key}"]`);
      if (!card) return;

      const change = payload.changes[key];
      card.querySelector('.kpi-value').textContent = formatter(payload.stats[key]);
      card.querySelector('.kpi-badge').textContent = change.display;
      card.querySelector('.kpi-badge').className = `kpi-badge ${change.direction === 'up' ? 'badge-up' : (change.direction === 'down' ? 'badge-dn' : 'badge-neutral')}`;
      card.querySelector('small').textContent = payload.rangeLabel;
    });

    document.getElementById('pendingNow').textContent = `${number(payload.stats.pending_orders)} pending`;
  };

  const updatePeriodControls = payload => {
    const periodLabel = document.getElementById('dashboardPeriodLabel');
    if (periodLabel) {
      periodLabel.textContent = payload.periodLabel;
    }

    document.querySelectorAll('.range-tab').forEach(tab => {
      tab.classList.toggle('active', tab.dataset.range === payload.activeRange);
    });

    document.querySelectorAll('.period-nav[data-step="1"]').forEach(button => {
      button.disabled = Number(payload.periodOffset || 0) >= 0;
    });
  };

  const renderStatusLegend = payload => {
    const legend = document.getElementById('statusLegend');
    const labels = payload.analytics.statuses.labels;
    const values = payload.analytics.statuses.values;

    legend.innerHTML = labels.map((label, index) => `
      <div class="dash-legend-row">
        <span><i style="background:${[colors.amber, colors.blue, colors.green, colors.gray, colors.red][index]}"></i>${escapeHtml(label)}</span>
        <strong>${number(values[index])}</strong>
      </div>
    `).join('');
  };

  const renderSimpleLegend = (elementId, labels, values, palette) => {
    const legend = document.getElementById(elementId);
    if (!legend) return;

    legend.innerHTML = labels.map((label, index) => `
      <div class="dash-legend-row">
        <span><i style="background:${palette[index]}"></i>${escapeHtml(label)}</span>
        <strong>${number(values[index])}</strong>
      </div>
    `).join('');
  };

  const renderMixLegend = (elementId, labels, values, palette) => {
    const legend = document.getElementById(elementId);
    if (!legend) return;

    legend.innerHTML = labels.map((label, index) => `
      <div class="dash-legend-row mix-count-row">
        <span>
          <b class="mix-count" style="border-color:${palette[index]}; color:${palette[index]}">${number(values[index])}</b>
          ${escapeHtml(label)}
        </span>
      </div>
    `).join('');
  };

  const renderMixLegends = payload => {
    renderMixLegend(
      'serviceMixLegend',
      payload.analytics.orderTypes.labels,
      payload.analytics.orderTypes.values,
      [colors.dineIn, colors.takeOutText]
    );

    renderMixLegend('paymentMixLegend', payload.analytics.payments.labels, payload.analytics.payments.values, [
      colors.dark,
      colors.blue,
    ]);
  };

  const renderTrendSummary = payload => {
    const summary = document.getElementById('revenueTrendSummary');
    if (!summary) return;

    const labels = payload.analytics.trend.labels;
    const revenues = payload.analytics.trend.revenue.map(value => Number(value || 0));
    const orders = payload.analytics.trend.orders.map(value => Number(value || 0));
    const activeIndexes = labels
      .map((label, index) => ({ label, index }))
      .filter(({ index }) => revenues[index] > 0 || orders[index] > 0);
    const peakRevenueIndex = revenues.reduce((bestIndex, value, index) => {
      const bestRevenue = revenues[bestIndex] || 0;
      const bestOrders = orders[bestIndex] || 0;

      if (value > bestRevenue) return index;
      if (value === bestRevenue && (orders[index] || 0) > bestOrders) return index;

      return bestIndex;
    }, 0);
    const busiestIndex = orders.reduce((bestIndex, value, index) => {
      const bestOrders = orders[bestIndex] || 0;
      const bestRevenue = revenues[bestIndex] || 0;

      if (value > bestOrders) return index;
      if (value === bestOrders && (revenues[index] || 0) > bestRevenue) return index;

      return bestIndex;
    }, 0);
    const quietIndex = activeIndexes.length
      ? activeIndexes.reduce((quiet, item) => {
          const quietOrders = orders[quiet.index] || 0;
          const quietRevenue = revenues[quiet.index] || 0;
          const itemOrders = orders[item.index] || 0;
          const itemRevenue = revenues[item.index] || 0;

          if (itemOrders < quietOrders) return item;
          if (itemOrders === quietOrders && itemRevenue < quietRevenue) return item;

          return quiet;
        }).index
      : null;

    summary.innerHTML = `
      <div class="trend-summary-card is-featured">
        <span>Peak Sales Window</span>
        <strong>${revenues[peakRevenueIndex] > 0 ? escapeHtml(labels[peakRevenueIndex]) : '-'}</strong>
        <small>${money(revenues[peakRevenueIndex] || 0)} sales</small>
      </div>
      <div class="trend-summary-card">
        <span>Busiest Order Window</span>
        <strong>${orders[busiestIndex] > 0 ? number(orders[busiestIndex]) + ' orders' : '-'}</strong>
        <small>${orders[busiestIndex] > 0 ? escapeHtml(labels[busiestIndex]) : 'No order volume yet'}</small>
      </div>
      <div class="trend-summary-card">
        <span>Quiet Window</span>
        <strong>${quietIndex === null ? '-' : escapeHtml(labels[quietIndex])}</strong>
        <small>${quietIndex === null ? 'No finished sales yet' : `${number(orders[quietIndex] || 0)} orders / ${money(revenues[quietIndex] || 0)}`}</small>
      </div>
      <div class="trend-summary-card">
        <span>Active Slots</span>
        <strong>${number(activeIndexes.length)} / ${number(labels.length)}</strong>
        <small>chart points with sales activity</small>
      </div>
    `;
  };

  const renderQueue = payload => {
    const body = document.getElementById('liveQueueBody');

    if (!payload.analytics.liveQueue.length) {
      body.innerHTML = '<tr><td colspan="6" class="queue-empty">No active orders right now.</td></tr>';
      return;
    }

    body.innerHTML = payload.analytics.liveQueue.map(order => `
      <tr>
        <td>#${escapeHtml(order.queue_number)}</td>
        <td>${escapeHtml(order.items_summary || 'No items')}</td>
        <td>${escapeHtml(order.order_type)}</td>
        <td>${escapeHtml(order.payment_method)}</td>
        <td>${escapeHtml(order.elapsed || '-')}</td>
        <td><span class="queue-status status-${escapeHtml(String(order.status || '').toLowerCase())}">${escapeHtml(order.status)}</span></td>
      </tr>
    `).join('');
  };

  const renderTopProducts = payload => {
    const list = document.getElementById('topProductsList');

    if (!payload.analytics.topProducts.length) {
      list.innerHTML = '<div class="queue-empty">No product sales yet.</div>';
      return;
    }

    list.innerHTML = payload.analytics.topProducts.map((product, index) => `
      <div class="compact-product-row">
        <div class="compact-product-rank">${index + 1}</div>
        <div class="compact-product-image">
          <img
            src="${escapeHtml(product.image_url || fallbackProductImage)}"
            alt="${escapeHtml(product.name)}"
            loading="lazy"
            onerror="this.src='${fallbackProductImage}'"
          >
        </div>
        <div class="compact-product-main">
          <div class="compact-product-line">
            <strong>${escapeHtml(product.name)}</strong>
            <span>${money(product.revenue)}</span>
          </div>
          <div class="compact-product-meta">${number(product.units)} units</div>
          <div class="compact-product-bar"><i style="width:${Math.max(0, Math.min(100, Number(product.share || 0)))}%"></i></div>
        </div>
      </div>
    `).join('');
  };

  const buildCharts = payload => {
    state.charts.revenueOrders = new Chart(document.getElementById('revenueOrdersChart'), {
      type: 'bar',
      data: {
        labels: payload.analytics.trend.labels,
        datasets: [
          {
            type: 'bar',
            label: 'Revenue',
            data: payload.analytics.trend.revenue,
            backgroundColor: colors.coral,
            borderRadius: 4,
            yAxisID: 'y',
          },
          {
            type: 'line',
            label: 'Orders',
            data: payload.analytics.trend.orders,
            borderColor: colors.dark,
            backgroundColor: colors.dark,
            borderWidth: 2,
            pointRadius: 2,
            tension: 0.3,
            yAxisID: 'y1',
          },
        ],
      },
      options: {
        ...chartBase,
        scales: {
          ...chartBase.scales,
          y: {
            ...chartBase.scales.y,
            ticks: { ...chartBase.scales.y.ticks, callback: value => money(value) },
          },
          y1: {
            beginAtZero: true,
            position: 'right',
            grid: { drawOnChartArea: false },
            ticks: { color: '#7b8492', precision: 0 },
          },
        },
      },
    });

    state.charts.status = buildDoughnut('statusChart', payload.analytics.statuses.labels, payload.analytics.statuses.values, [
      colors.amber,
      colors.blue,
      colors.green,
      colors.gray,
      colors.red,
    ]);

    state.charts.service = buildDoughnut(
      'serviceMixChart',
      payload.analytics.orderTypes.labels,
      payload.analytics.orderTypes.values,
      [colors.dineIn, colors.takeOut],
      'pie'
    );

    state.charts.payment = buildDoughnut('paymentMixChart', payload.analytics.payments.labels, payload.analytics.payments.values, [
      colors.dark,
      colors.blue,
    ], 'pie');

    state.charts.handleTime = new Chart(document.getElementById('handleTimeChart'), {
      type: 'bar',
      data: {
        labels: payload.analytics.handleTime.labels,
        datasets: [{
          label: 'Orders',
          data: payload.analytics.handleTime.values,
          backgroundColor: colors.dark,
          borderRadius: 4,
        }],
      },
      options: chartBase,
    });
  };

  const buildDoughnut = (id, labels, values, palette, type = 'doughnut') => {
    const realData = hasData(values);

    return new Chart(document.getElementById(id), {
      type,
      data: {
        labels: realData ? labels : ['No data'],
        datasets: [{
          data: realData ? values : [1],
          backgroundColor: realData ? palette : [colors.softGray],
          borderWidth: 0,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: type === 'doughnut' ? '68%' : 0,
        plugins: {
          legend: { display: false },
          tooltip: chartBase.plugins.tooltip,
        },
      },
    });
  };

  const updateCharts = payload => {
    state.charts.revenueOrders.data.labels = payload.analytics.trend.labels;
    state.charts.revenueOrders.data.datasets[0].data = payload.analytics.trend.revenue;
    state.charts.revenueOrders.data.datasets[1].data = payload.analytics.trend.orders;
    state.charts.revenueOrders.update();

    updateDoughnut(state.charts.status, payload.analytics.statuses.labels, payload.analytics.statuses.values);
    updateDoughnut(state.charts.service, payload.analytics.orderTypes.labels, payload.analytics.orderTypes.values);
    updateDoughnut(state.charts.payment, payload.analytics.payments.labels, payload.analytics.payments.values);

    state.charts.handleTime.data.labels = payload.analytics.handleTime.labels;
    state.charts.handleTime.data.datasets[0].data = payload.analytics.handleTime.values;
    state.charts.handleTime.update();
  };

  const updateDoughnut = (chart, labels, values) => {
    chart.data.labels = hasData(values) ? labels : ['No data'];
    chart.data.datasets[0].data = hasData(values) ? values : [1];
    chart.update();
  };

  const renderDashboard = payload => {
    updatePeriodControls(payload);
    updateKpis(payload);
    renderStatusLegend(payload);
    renderMixLegends(payload);
    renderTrendSummary(payload);
    renderQueue(payload);
    renderTopProducts(payload);

    if (Object.keys(state.charts).length) {
      updateCharts(payload);
    } else {
      buildCharts(payload);
    }
  };

  window.setDashboardRange = function (range) {
    state.activeRange = range;
    state.periodOffset = 0;

    fetchDashboard();
  };

  window.moveDashboardPeriod = function (step) {
    state.periodOffset = Math.min(0, state.periodOffset + Number(step || 0));

    fetchDashboard();
  };

  const fetchDashboard = () => {
    window.clearTimeout(state.debounceTimer);
    state.debounceTimer = window.setTimeout(() => {
      fetch(`${dashboardEndpoint}?range=${encodeURIComponent(state.activeRange)}&offset=${encodeURIComponent(state.periodOffset)}`, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      })
        .then(response => response.json())
        .then(payload => {
          state.activeRange = payload.activeRange;
          state.periodOffset = Number(payload.periodOffset || 0);
          renderDashboard(payload);
        });
    }, 200);
  };

  document.querySelectorAll('.range-tab').forEach(tab => {
    tab.addEventListener('click', () => window.setDashboardRange(tab.dataset.range));
  });

  document.querySelectorAll('.period-nav').forEach(button => {
    button.addEventListener('click', () => {
      if (!button.disabled) {
        window.moveDashboardPeriod(button.dataset.step);
      }
    });
  });

  renderDashboard(initialPayload);
});
</script>
@endpush
