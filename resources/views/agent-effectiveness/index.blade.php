@extends('admin.layout')
@section('page-title', 'Agent Effectiveness')

@section('content')
<div class="agent-effectiveness" data-default-range="{{ $defaultRange }}">
  <div class="agent-toolbar">
    <div>
      <h3>Agent Effectiveness</h3>
      <p>Live service performance across order-handling agents.</p>
    </div>
    <div class="agent-range-toggle" role="group" aria-label="Time range">
      @foreach($ranges as $key => $label)
        <button type="button" class="agent-range-btn {{ $key === $defaultRange ? 'active' : '' }}" data-range="{{ $key }}">
          {{ $label }}
        </button>
      @endforeach
    </div>
  </div>

  <div class="agent-schema-notice" id="agentSchemaNotice" hidden>
    Agent role data is available, but no order assignment column was found yet. Add `orders.agent_id` and optional timing columns such as `started_at` and `completed_at` to populate operational results.
  </div>

  <section class="agent-metric-grid" id="agentMetricGrid" aria-live="polite">
    @foreach(['Agents on Duty', 'Avg Handle Time', 'Utilization Rate', 'Orders / Agent'] as $label)
      <article class="agent-metric-card is-loading">
        <span>{{ $label }}</span>
        <strong>--</strong>
        <em>+0.0%</em>
      </article>
    @endforeach
  </section>

  <div class="agent-dashboard-grid">
    <section class="agent-card agent-card-wide">
      <div class="agent-card-head">
        <div>
          <span>Individual performance</span>
          <h4>Orders Handled by Agent</h4>
        </div>
      </div>
      <div class="agent-chart-frame">
        <canvas id="agentPerformanceChart"></canvas>
      </div>
    </section>

    <section class="agent-card">
      <div class="agent-card-head">
        <div>
          <span>Completion speed</span>
          <h4>Handle Time Distribution</h4>
        </div>
      </div>
      <div class="agent-chart-frame">
        <canvas id="handleTimeChart"></canvas>
      </div>
    </section>
  </div>

  <section class="agent-card">
    <div class="agent-card-head">
      <div>
        <span>Agent ranking</span>
        <h4>Leaderboard</h4>
      </div>
    </div>
    <div class="agent-table-wrap">
      <table class="agent-table">
        <thead>
          <tr>
            <th>Rank</th>
            <th><button type="button" data-sort="name">Agent Name</button></th>
            <th><button type="button" data-sort="orders_handled">Orders Handled</button></th>
            <th><button type="button" data-sort="average_handle_time">Average Handle Time</button></th>
            <th><button type="button" data-sort="revenue_generated">Revenue Generated</button></th>
            <th><button type="button" data-sort="status">Status</button></th>
          </tr>
        </thead>
        <tbody id="agentLeaderboardBody">
          <tr>
            <td colspan="6" class="agent-empty">Loading agent data...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>

  <section class="agent-card">
    <div class="agent-card-head">
      <div>
        <span id="timelineDate">Today</span>
        <h4>Agent Activity Timeline</h4>
      </div>
    </div>
    <div class="agent-timeline" id="agentTimeline">
      <div class="agent-empty">Loading timeline...</div>
    </div>
  </section>
</div>
@endsection

@push('styles')
<style>
.agent-effectiveness {
  display: grid;
  gap: 18px;
}

.agent-toolbar {
  align-items: center;
  display: flex;
  gap: 16px;
  justify-content: space-between;
}

.agent-toolbar h3 {
  color: var(--color-dark);
  font-family: var(--font-heading);
  font-size: 1.2rem;
  font-weight: 800;
  margin: 0;
}

.agent-toolbar p {
  color: #6b7280;
  font-size: 0.84rem;
  margin: 3px 0 0;
}

.agent-range-toggle {
  background: #ffffff;
  border: 0.5px solid #dfe3e8;
  border-radius: 8px;
  display: inline-flex;
  overflow: hidden;
}

.agent-range-btn {
  background: #ffffff;
  border: 0;
  border-right: 0.5px solid #dfe3e8;
  color: #566070;
  cursor: pointer;
  font-size: 0.78rem;
  font-weight: 800;
  padding: 9px 14px;
}

.agent-range-btn:last-child {
  border-right: 0;
}

.agent-range-btn.active {
  background: var(--color-dark);
  color: #ffffff;
}

.agent-schema-notice {
  background: #fff7ed;
  border: 0.5px solid #fed7aa;
  border-radius: 8px;
  color: #9a3412;
  font-size: 0.82rem;
  padding: 12px 14px;
}

.agent-metric-grid {
  display: grid;
  gap: 14px;
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.agent-metric-card,
.agent-card {
  background: #ffffff;
  border: 0.5px solid #dfe3e8;
  border-radius: 8px;
}

.agent-metric-card {
  display: grid;
  gap: 8px;
  min-height: 132px;
  padding: 18px;
}

.agent-metric-card span,
.agent-card-head span {
  color: #6b7280;
  font-size: 0.74rem;
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.agent-metric-card strong {
  color: var(--color-dark);
  font-family: var(--font-heading);
  font-size: 1.8rem;
  line-height: 1;
}

.agent-change {
  align-items: center;
  border-radius: 999px;
  display: inline-flex;
  font-size: 0.72rem;
  font-style: normal;
  font-weight: 800;
  justify-content: center;
  padding: 4px 9px;
  width: max-content;
}

.agent-change.increase {
  background: #dcfce7;
  color: #166534;
}

.agent-change.decrease {
  background: #fee2e2;
  color: #991b1b;
}

.agent-dashboard-grid {
  display: grid;
  gap: 14px;
  grid-template-columns: minmax(0, 1.45fr) minmax(320px, 0.75fr);
}

.agent-card {
  min-width: 0;
  padding: 18px;
}

.agent-card-head {
  align-items: center;
  display: flex;
  justify-content: space-between;
  margin-bottom: 14px;
}

.agent-card-head h4 {
  color: var(--color-dark);
  font-family: var(--font-heading);
  font-size: 1rem;
  font-weight: 800;
  margin: 2px 0 0;
}

.agent-chart-frame {
  height: 320px;
  position: relative;
}

.agent-card:not(.agent-card-wide) .agent-chart-frame {
  height: 300px;
}

.agent-table-wrap {
  overflow-x: auto;
}

.agent-table {
  border-collapse: collapse;
  font-size: 0.84rem;
  width: 100%;
}

.agent-table th,
.agent-table td {
  border-bottom: 0.5px solid #edf0f3;
  padding: 12px 10px;
  text-align: left;
  white-space: nowrap;
}

.agent-table th {
  color: #6b7280;
  font-size: 0.72rem;
  font-weight: 900;
  text-transform: uppercase;
}

.agent-table th button {
  background: transparent;
  border: 0;
  color: inherit;
  cursor: pointer;
  font: inherit;
  padding: 0;
  text-align: left;
  text-transform: inherit;
}

.agent-table tbody tr:hover {
  background: #fafafa;
}

.agent-rank {
  color: var(--color-red-deep);
  font-weight: 900;
}

.agent-status {
  border-radius: 999px;
  display: inline-flex;
  font-size: 0.7rem;
  font-weight: 900;
  padding: 4px 9px;
  text-transform: uppercase;
}

.agent-status.active {
  background: #dcfce7;
  color: #166534;
}

.agent-status.idle {
  background: #fef9c3;
  color: #854d0e;
}

.agent-status.offline {
  background: #f3f4f6;
  color: #6b7280;
}

.agent-empty {
  color: #8a919e;
  padding: 28px;
  text-align: center;
}

.agent-timeline {
  display: grid;
  gap: 12px;
}

.agent-timeline-scale {
  display: grid;
  grid-template-columns: 150px minmax(560px, 1fr);
  gap: 14px;
}

.agent-timeline-labels {
  color: #7b8492;
  display: flex;
  font-size: 0.7rem;
  font-weight: 800;
  justify-content: space-between;
}

.agent-timeline-row {
  align-items: center;
  display: grid;
  gap: 14px;
  grid-template-columns: 150px minmax(560px, 1fr);
}

.agent-timeline-agent {
  min-width: 0;
}

.agent-timeline-agent strong {
  color: var(--color-dark);
  display: block;
  font-size: 0.84rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.agent-timeline-agent span {
  color: #8a919e;
  font-size: 0.72rem;
}

.agent-timeline-track {
  background: #f3f4f6;
  border: 0.5px solid #e5e7eb;
  border-radius: 999px;
  height: 28px;
  overflow: hidden;
  position: relative;
}

.agent-timeline-segment {
  border-radius: 999px;
  height: 100%;
  position: absolute;
  top: 0;
}

.agent-timeline-segment.active {
  background: #16a34a;
}

.agent-timeline-segment.idle {
  background: #e5e7eb;
}

@media (max-width: 1180px) {
  .agent-metric-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .agent-dashboard-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 760px) {
  .agent-toolbar {
    align-items: stretch;
    flex-direction: column;
  }

  .agent-range-toggle {
    width: 100%;
  }

  .agent-range-btn {
    flex: 1;
  }

  .agent-metric-grid {
    grid-template-columns: 1fr;
  }
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const endpoints = {
    overview: @json(route('admin.agent-effectiveness.overview')),
    leaderboard: @json(route('admin.agent-effectiveness.leaderboard')),
    performance: @json(route('admin.agent-effectiveness.performance-chart')),
    distribution: @json(route('admin.agent-effectiveness.handle-time-distribution')),
    timeline: @json(route('admin.agent-effectiveness.activity-timeline')),
  };

  const state = {
    range: document.querySelector('.agent-effectiveness').dataset.defaultRange || '1d',
    sort: 'orders_handled',
    direction: 'desc',
    charts: {},
  };

  const money = value => new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
  }).format(Number(value || 0));

  const minutes = value => `${Number(value || 0).toFixed(1)} min`;
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;',
  }[char]));
  const classToken = value => String(value ?? '').toLowerCase().replace(/[^a-z0-9_-]/g, '');

  const fetchJson = (url, params = {}) => {
    const query = new URLSearchParams(params);
    return fetch(`${url}?${query.toString()}`, {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    }).then(response => {
      if (!response.ok) {
        throw new Error(`Request failed: ${response.status}`);
      }

      return response.json();
    });
  };

  const renderMetrics = payload => {
    const grid = document.getElementById('agentMetricGrid');
    const notice = document.getElementById('agentSchemaNotice');

    notice.hidden = Boolean(payload.meta.uses_agent_assignments);
    grid.innerHTML = payload.metrics.map(metric => `
      <article class="agent-metric-card">
        <span>${escapeHtml(metric.label)}</span>
        <strong>${escapeHtml(metric.display)}</strong>
        <em class="agent-change ${classToken(metric.change.direction)}">${escapeHtml(metric.change.display)}</em>
      </article>
    `).join('');
  };

  const renderLeaderboard = payload => {
    const body = document.getElementById('agentLeaderboardBody');

    if (!payload.agents.length) {
      body.innerHTML = '<tr><td colspan="6" class="agent-empty">No agents found with the agent role.</td></tr>';
      return;
    }

    body.innerHTML = payload.agents.map(agent => `
      <tr>
        <td class="agent-rank">#${agent.rank}</td>
        <td><strong>${escapeHtml(agent.name)}</strong></td>
        <td>${agent.orders_handled}</td>
        <td>${minutes(agent.average_handle_time)}</td>
        <td>${money(agent.revenue_generated)}</td>
        <td><span class="agent-status ${classToken(agent.status)}">${escapeHtml(agent.status)}</span></td>
      </tr>
    `).join('');
  };

  const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: {
        labels: {
          boxWidth: 10,
          color: '#566070',
          font: { size: 11, weight: 700 },
        },
      },
      tooltip: {
        backgroundColor: '#1a1a2e',
        borderColor: '#2f3245',
        borderWidth: 1,
        padding: 10,
      },
    },
    scales: {
      x: {
        grid: { display: false },
        ticks: { color: '#7b8492', font: { weight: 700 } },
      },
      y: {
        beginAtZero: true,
        grid: { color: '#eef1f4' },
        ticks: { color: '#7b8492', precision: 0 },
      },
    },
  };

  const renderPerformanceChart = payload => {
    const context = document.getElementById('agentPerformanceChart');
    state.charts.performance?.destroy();

    state.charts.performance = new Chart(context, {
      type: 'line',
      data: {
        labels: payload.labels,
        datasets: payload.datasets.map(dataset => ({
          ...dataset,
          borderWidth: 2,
          pointRadius: 2,
          pointHoverRadius: 4,
          tension: 0.32,
          fill: false,
        })),
      },
      options: chartOptions,
    });
  };

  const renderDistributionChart = payload => {
    const context = document.getElementById('handleTimeChart');
    state.charts.distribution?.destroy();

    state.charts.distribution = new Chart(context, {
      type: 'bar',
      data: {
        labels: payload.labels,
        datasets: [{
          label: 'Orders',
          data: payload.values,
          backgroundColor: '#1a1a2e',
          borderRadius: 4,
        }],
      },
      options: {
        ...chartOptions,
        plugins: {
          ...chartOptions.plugins,
          legend: { display: false },
        },
      },
    });
  };

  const renderTimeline = payload => {
    const timeline = document.getElementById('agentTimeline');
    document.getElementById('timelineDate').textContent = payload.date;

    if (!payload.rows.length) {
      timeline.innerHTML = '<div class="agent-empty">No agent activity for this period.</div>';
      return;
    }

    const scale = `
      <div class="agent-timeline-scale">
        <span></span>
        <div class="agent-timeline-labels">
          ${payload.labels.map(label => `<span>${escapeHtml(label)}</span>`).join('')}
        </div>
      </div>
    `;

    const rows = payload.rows.map(row => `
      <div class="agent-timeline-row">
        <div class="agent-timeline-agent">
          <strong>${escapeHtml(row.agent)}</strong>
          <span>${escapeHtml(row.status)}</span>
        </div>
        <div class="agent-timeline-track">
          ${row.segments.map(segment => `
            <span
              class="agent-timeline-segment ${classToken(segment.type)}"
              title="${escapeHtml(segment.type)}: ${escapeHtml(segment.start)} - ${escapeHtml(segment.end)}"
              style="left:${segment.left}%;width:${segment.width}%"
            ></span>
          `).join('')}
        </div>
      </div>
    `).join('');

    timeline.innerHTML = scale + rows;
  };

  const refresh = () => {
    const params = { range: state.range };
    const sortedParams = { ...params, sort: state.sort, direction: state.direction };

    Promise.all([
      fetchJson(endpoints.overview, params),
      fetchJson(endpoints.leaderboard, sortedParams),
      fetchJson(endpoints.performance, params),
      fetchJson(endpoints.distribution, params),
      fetchJson(endpoints.timeline, params),
    ])
      .then(([overview, leaderboard, performance, distribution, timeline]) => {
        renderMetrics(overview);
        renderLeaderboard(leaderboard);
        renderPerformanceChart(performance);
        renderDistributionChart(distribution);
        renderTimeline(timeline);
      })
      .catch(error => {
        document.getElementById('agentLeaderboardBody').innerHTML = `<tr><td colspan="6" class="agent-empty">${escapeHtml(error.message)}</td></tr>`;
      });
  };

  document.querySelectorAll('.agent-range-btn').forEach(button => {
    button.addEventListener('click', () => {
      state.range = button.dataset.range;
      document.querySelectorAll('.agent-range-btn').forEach(item => item.classList.remove('active'));
      button.classList.add('active');
      refresh();
    });
  });

  document.querySelectorAll('.agent-table th button[data-sort]').forEach(button => {
    button.addEventListener('click', () => {
      const sort = button.dataset.sort;

      if (state.sort === sort) {
        state.direction = state.direction === 'asc' ? 'desc' : 'asc';
      } else {
        state.sort = sort;
        state.direction = sort === 'name' || sort === 'status' ? 'asc' : 'desc';
      }

      fetchJson(endpoints.leaderboard, {
        range: state.range,
        sort: state.sort,
        direction: state.direction,
      }).then(renderLeaderboard);
    });
  });

  refresh();
});
</script>
@endpush
