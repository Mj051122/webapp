<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class AgentEffectivenessController extends Controller
{
    private const RANGE_LABELS = [
        '1d' => '1 Day',
        '7d' => '7 Days',
        '1m' => '1 Month',
    ];

    private const CHART_COLORS = [
        '#BD114A',
        '#1a1a2e',
        '#2563eb',
        '#16a34a',
        '#f59e0b',
        '#7c3aed',
        '#0f766e',
        '#dc2626',
        '#475569',
    ];

    public function index(): View
    {
        return view('agent-effectiveness.index', [
            'ranges' => self::RANGE_LABELS,
            'defaultRange' => '1d',
        ]);
    }

    public function overview(Request $request): JsonResponse
    {
        $range = $this->resolveRange($request);
        $agents = $this->agents();

        $current = $this->periodSummary($range['start'], $range['end'], $agents);
        $previous = $this->periodSummary($range['previous_start'], $range['previous_end'], $agents);

        return response()->json([
            'range' => $range['key'],
            'metrics' => [
                [
                    'key' => 'agents_on_duty',
                    'label' => 'Agents on Duty',
                    'value' => $current['agents_on_duty'],
                    'display' => number_format($current['agents_on_duty']),
                    'change' => $this->percentageChange($current['agents_on_duty'], $previous['agents_on_duty']),
                ],
                [
                    'key' => 'average_handle_time',
                    'label' => 'Avg Handle Time',
                    'value' => $current['average_handle_time'],
                    'display' => number_format($current['average_handle_time'], 1) . ' min',
                    'change' => $this->percentageChange($current['average_handle_time'], $previous['average_handle_time']),
                ],
                [
                    'key' => 'utilization_rate',
                    'label' => 'Utilization Rate',
                    'value' => $current['utilization_rate'],
                    'display' => number_format($current['utilization_rate'], 1) . '%',
                    'change' => $this->percentageChange($current['utilization_rate'], $previous['utilization_rate']),
                ],
                [
                    'key' => 'orders_per_agent',
                    'label' => 'Orders / Agent',
                    'value' => $current['orders_per_agent'],
                    'display' => number_format($current['orders_per_agent'], 1),
                    'change' => $this->percentageChange($current['orders_per_agent'], $previous['orders_per_agent']),
                ],
            ],
            'meta' => [
                'label' => self::RANGE_LABELS[$range['key']],
                'agent_count' => $agents->count(),
                'uses_agent_assignments' => $this->hasOrderColumn('agent_id'),
            ],
        ]);
    }

    public function leaderboard(Request $request): JsonResponse
    {
        $range = $this->resolveRange($request);
        $agents = $this->agents();
        $rows = $this->agentRows($range['start'], $range['end'], $agents);
        $sort = $request->query('sort', 'orders_handled');
        $direction = $request->query('direction', 'desc') === 'asc' ? 'asc' : 'desc';

        $allowedSorts = [
            'name',
            'orders_handled',
            'average_handle_time',
            'revenue_generated',
            'status',
        ];

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'orders_handled';
        }

        $sorted = $direction === 'asc'
            ? $rows->sortBy($sort, SORT_REGULAR)
            : $rows->sortByDesc($sort, SORT_REGULAR);

        return response()->json([
            'agents' => $sorted->values()->map(function (array $row, int $index) {
                $row['rank'] = $index + 1;
                return $row;
            }),
        ]);
    }

    public function performanceChart(Request $request): JsonResponse
    {
        $range = $this->resolveRange($request);
        $agents = $this->agents();
        $buckets = $this->bucketsForRange($range);
        $agentSeries = $agents->mapWithKeys(fn (User $agent) => [
            $agent->id => array_fill_keys(array_column($buckets, 'key'), 0),
        ]);

        if ($agents->isEmpty() || ! $this->hasOrderColumn('agent_id')) {
            return response()->json([
                'labels' => array_column($buckets, 'label'),
                'datasets' => $agents->values()->map(function (User $agent, int $index) use ($agentSeries) {
                    return [
                        'label' => $agent->name,
                        'data' => array_values($agentSeries[$agent->id] ?? []),
                        'borderColor' => self::CHART_COLORS[$index % count(self::CHART_COLORS)],
                        'backgroundColor' => self::CHART_COLORS[$index % count(self::CHART_COLORS)],
                    ];
                }),
            ]);
        }

        $completedAt = $this->completedTimestampColumn();
        $orders = $this->completedOrdersQuery($range['start'], $range['end'], $agents)
            ->get(['id', 'agent_id', 'status', $completedAt]);

        foreach ($orders as $order) {
            $agentId = (int) $order->agent_id;

            if (! $agentSeries->has($agentId)) {
                continue;
            }

            $completed = $this->dateValue($order, $completedAt);
            $bucketKey = $range['bucket'] === 'hour'
                ? $completed->format('Y-m-d H:00')
                : $completed->format('Y-m-d');

            if (array_key_exists($bucketKey, $agentSeries[$agentId])) {
                $series = $agentSeries[$agentId];
                $series[$bucketKey]++;
                $agentSeries[$agentId] = $series;
            }
        }

        return response()->json([
            'labels' => array_column($buckets, 'label'),
            'datasets' => $agents->values()->map(function (User $agent, int $index) use ($agentSeries) {
                return [
                    'label' => $agent->name,
                    'data' => array_values($agentSeries[$agent->id] ?? []),
                    'borderColor' => self::CHART_COLORS[$index % count(self::CHART_COLORS)],
                    'backgroundColor' => self::CHART_COLORS[$index % count(self::CHART_COLORS)],
                ];
            }),
        ]);
    }

    public function handleTimeDistribution(Request $request): JsonResponse
    {
        $range = $this->resolveRange($request);
        $agents = $this->agents();
        $distribution = [
            '0-5 min' => 0,
            '5-10 min' => 0,
            '10-20 min' => 0,
            '20+ min' => 0,
        ];

        if ($agents->isEmpty() || ! $this->hasOrderColumn('agent_id')) {
            return response()->json([
                'labels' => array_keys($distribution),
                'values' => array_values($distribution),
            ]);
        }

        $startedAt = $this->startedTimestampColumn();
        $completedAt = $this->completedTimestampColumn();

        $orders = $this->completedOrdersQuery($range['start'], $range['end'], $agents)
            ->get(['id', 'agent_id', 'status', 'created_at', 'updated_at', $startedAt, $completedAt]);

        foreach ($orders as $order) {
            $minutes = $this->handleMinutes($order);

            if ($minutes <= 5) {
                $distribution['0-5 min']++;
            } elseif ($minutes <= 10) {
                $distribution['5-10 min']++;
            } elseif ($minutes <= 20) {
                $distribution['10-20 min']++;
            } else {
                $distribution['20+ min']++;
            }
        }

        return response()->json([
            'labels' => array_keys($distribution),
            'values' => array_values($distribution),
        ]);
    }

    public function activityTimeline(Request $request): JsonResponse
    {
        $range = $this->resolveRange($request);
        $agents = $this->agents();
        $rows = $this->agentRows($range['start'], $range['end'], $agents)->keyBy('id');
        $timelineDay = $range['end']->copy()->startOfDay();
        $windowStart = $timelineDay->copy();
        $windowEnd = $timelineDay->copy()->endOfDay();
        $totalSeconds = max(1, $windowStart->diffInSeconds($windowEnd));
        $startedAt = $this->startedTimestampColumn();
        $completedAt = $this->completedTimestampColumn();

        $segmentsByAgent = $agents->mapWithKeys(fn (User $agent) => [$agent->id => []])->all();

        $orders = ($agents->isEmpty() || ! $this->hasOrderColumn('agent_id'))
            ? collect()
            : $this->ordersWithAgentsQuery($windowStart, $windowEnd, $agents)
                ->whereIn('status', ['Preparing', 'Ready', 'Served'])
                ->get(['id', 'agent_id', 'status', 'created_at', 'updated_at', $startedAt, $completedAt]);

        foreach ($orders as $order) {
            $agentId = (int) $order->agent_id;
            $start = $this->dateValue($order, $startedAt)->max($windowStart);
            $end = $order->status === 'Served'
                ? $this->dateValue($order, $completedAt)->min($windowEnd)
                : now()->min($windowEnd);

            if ($end->lessThanOrEqualTo($start)) {
                continue;
            }

            $segmentsByAgent[$agentId][] = [
                'start' => $start,
                'end' => $end,
            ];
        }

        return response()->json([
            'date' => $timelineDay->format('M j, Y'),
            'labels' => collect(range(0, 24, 4))->map(fn (int $hour) => str_pad((string) $hour, 2, '0', STR_PAD_LEFT) . ':00'),
            'rows' => $agents->values()->map(function (User $agent) use ($segmentsByAgent, $rows, $windowStart, $windowEnd, $totalSeconds) {
                $activeSegments = $this->mergeSegments($segmentsByAgent[$agent->id] ?? []);
                $segments = $this->withIdleSegments($activeSegments, $windowStart, $windowEnd);

                return [
                    'agent' => $agent->name,
                    'status' => $rows[$agent->id]['status'] ?? 'Offline',
                    'segments' => collect($segments)->map(function (array $segment) use ($windowStart, $totalSeconds) {
                        $left = ($windowStart->diffInSeconds($segment['start'], false) / $totalSeconds) * 100;
                        $width = ($segment['start']->diffInSeconds($segment['end']) / $totalSeconds) * 100;

                        return [
                            'type' => $segment['type'],
                            'start' => $segment['start']->format('H:i'),
                            'end' => $segment['end']->format('H:i'),
                            'left' => max(0, min(100, round($left, 2))),
                            'width' => max(0.4, min(100, round($width, 2))),
                        ];
                    })->values(),
                ];
            }),
        ]);
    }

    private function resolveRange(Request $request): array
    {
        $key = array_key_exists($request->query('range'), self::RANGE_LABELS)
            ? $request->query('range')
            : '1d';

        $end = now();

        if ($key === '7d') {
            $start = $end->copy()->subDays(6)->startOfDay();
            $previousStart = $start->copy()->subDays(7);
            $previousEnd = $start->copy()->subSecond();
            $bucket = 'day';
        } elseif ($key === '1m') {
            $start = $end->copy()->subMonth()->startOfDay();
            $seconds = $start->diffInSeconds($end);
            $previousEnd = $start->copy()->subSecond();
            $previousStart = $previousEnd->copy()->subSeconds($seconds);
            $bucket = 'day';
        } else {
            $start = $end->copy()->startOfDay();
            $previousStart = $start->copy()->subDay();
            $previousEnd = $start->copy()->subSecond();
            $bucket = 'hour';
        }

        return compact('key', 'start', 'end', 'previousStart', 'previousEnd', 'bucket') + [
            'previous_start' => $previousStart,
            'previous_end' => $previousEnd,
        ];
    }

    private function agents(): Collection
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('roles') || ! Schema::hasTable('model_has_roles')) {
            return collect();
        }

        try {
            return User::query()
                ->role('agent')
                ->orderBy('name')
                ->get(['id', 'name', 'email']);
        } catch (Throwable) {
            return collect();
        }
    }

    private function periodSummary(Carbon $start, Carbon $end, Collection $agents): array
    {
        $rows = $this->agentRows($start, $end, $agents);
        $ordersHandled = $rows->sum('orders_handled');
        $handleMinutes = $rows->sum('total_handle_minutes');
        $agentsOnDuty = $rows->whereIn('status', ['Active', 'Idle'])->count();
        $periodMinutes = max(1, $start->diffInMinutes($end));
        $availableMinutes = max(1, $agents->count() * $periodMinutes);
        $activeMinutes = $rows->sum('active_minutes');

        return [
            'agents_on_duty' => $agentsOnDuty,
            'average_handle_time' => $ordersHandled > 0 ? $handleMinutes / $ordersHandled : 0,
            'utilization_rate' => min(100, ($activeMinutes / $availableMinutes) * 100),
            'orders_per_agent' => $agents->count() > 0 ? $ordersHandled / $agents->count() : 0,
        ];
    }

    private function agentRows(Carbon $start, Carbon $end, Collection $agents): Collection
    {
        if ($agents->isEmpty()) {
            return collect();
        }

        $rows = $agents->mapWithKeys(fn (User $agent) => [
            $agent->id => [
                'id' => $agent->id,
                'name' => $agent->name,
                'orders_handled' => 0,
                'average_handle_time' => 0,
                'total_handle_minutes' => 0,
                'revenue_generated' => 0,
                'active_minutes' => 0,
                'status' => 'Offline',
            ],
        ]);

        if (! $this->hasOrderColumn('agent_id')) {
            return $rows->values();
        }

        $completedAt = $this->completedTimestampColumn();
        $orders = $this->completedOrdersQuery($start, $end, $agents)
            ->get(['id', 'agent_id', 'status', 'total', 'created_at', 'updated_at', $this->startedTimestampColumn(), $completedAt]);

        foreach ($orders as $order) {
            $agentId = (int) $order->agent_id;

            if (! $rows->has($agentId)) {
                continue;
            }

            $minutes = $this->handleMinutes($order);
            $row = $rows[$agentId];
            $row['orders_handled']++;
            $row['total_handle_minutes'] += $minutes;
            $row['active_minutes'] += $minutes;
            $row['revenue_generated'] += (float) $order->total;
            $row['status'] = 'Idle';
            $rows[$agentId] = $row;
        }

        $activeOrders = $this->ordersWithAgentsQuery($start, $end, $agents)
            ->whereIn('status', ['Preparing', 'Ready'])
            ->get(['id', 'agent_id', 'status', 'created_at', 'updated_at', $this->startedTimestampColumn()]);

        foreach ($activeOrders as $order) {
            $agentId = (int) $order->agent_id;

            if (! $rows->has($agentId)) {
                continue;
            }

            $row = $rows[$agentId];
            $activeStart = $this->dateValue($order, $this->startedTimestampColumn())->max($start);
            $row['active_minutes'] += $activeStart->diffInMinutes(now()->min($end));
            $row['status'] = 'Active';
            $rows[$agentId] = $row;
        }

        return $rows->map(function (array $row) {
            $row['average_handle_time'] = $row['orders_handled'] > 0
                ? $row['total_handle_minutes'] / $row['orders_handled']
                : 0;

            $row['revenue_generated'] = round($row['revenue_generated'], 2);

            return $row;
        })->values();
    }

    private function completedOrdersQuery(Carbon $start, Carbon $end, Collection $agents): Builder
    {
        return $this->ordersWithAgentsQuery($start, $end, $agents, $this->completedTimestampColumn())
            ->where('status', 'Served');
    }

    private function ordersWithAgentsQuery(Carbon $start, Carbon $end, Collection $agents, ?string $dateColumn = null): Builder
    {
        $dateColumn ??= 'created_at';
        $query = Order::query()->whereBetween($dateColumn, [$start, $end]);

        if (! $this->hasOrderColumn('agent_id') || $agents->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('agent_id', $agents->pluck('id'));
    }

    private function bucketsForRange(array $range): array
    {
        $buckets = [];
        $cursor = $range['bucket'] === 'hour'
            ? $range['start']->copy()->startOfHour()
            : $range['start']->copy()->startOfDay();
        $end = $range['bucket'] === 'hour'
            ? $range['end']->copy()->endOfHour()
            : $range['end']->copy()->endOfDay();

        while ($cursor->lessThanOrEqualTo($end)) {
            $buckets[] = [
                'key' => $range['bucket'] === 'hour' ? $cursor->format('Y-m-d H:00') : $cursor->format('Y-m-d'),
                'label' => $range['bucket'] === 'hour' ? $cursor->format('g A') : $cursor->format('M j'),
            ];

            $range['bucket'] === 'hour' ? $cursor->addHour() : $cursor->addDay();
        }

        return $buckets;
    }

    private function handleMinutes(Order $order): float
    {
        $start = $this->dateValue($order, $this->startedTimestampColumn());
        $end = $this->dateValue($order, $this->completedTimestampColumn());

        return max(0, round($start->diffInSeconds($end) / 60, 1));
    }

    private function startedTimestampColumn(): string
    {
        foreach (['started_at', 'accepted_at', 'assigned_at'] as $column) {
            if ($this->hasOrderColumn($column)) {
                return $column;
            }
        }

        return 'created_at';
    }

    private function completedTimestampColumn(): string
    {
        foreach (['completed_at', 'served_at', 'finished_at'] as $column) {
            if ($this->hasOrderColumn($column)) {
                return $column;
            }
        }

        return 'updated_at';
    }

    private function dateValue(Order $order, string $column): Carbon
    {
        $value = $order->{$column} ?? $order->created_at ?? now();

        return $value instanceof Carbon ? $value->copy() : Carbon::parse($value);
    }

    private function hasOrderColumn(string $column): bool
    {
        return Schema::hasTable('orders') && Schema::hasColumn('orders', $column);
    }

    private function percentageChange(float|int $current, float|int $previous): array
    {
        if ((float) $previous === 0.0) {
            $value = (float) $current > 0 ? 100.0 : 0.0;
        } else {
            $value = (($current - $previous) / abs($previous)) * 100;
        }

        return [
            'value' => round($value, 1),
            'display' => ($value >= 0 ? '+' : '') . number_format($value, 1) . '%',
            'direction' => $value >= 0 ? 'increase' : 'decrease',
        ];
    }

    private function mergeSegments(array $segments): array
    {
        usort($segments, fn (array $a, array $b) => $a['start']->timestamp <=> $b['start']->timestamp);
        $merged = [];

        foreach ($segments as $segment) {
            if (empty($merged) || $segment['start']->greaterThan(end($merged)['end'])) {
                $merged[] = $segment;
                continue;
            }

            $last = array_pop($merged);
            $last['end'] = $segment['end']->greaterThan($last['end']) ? $segment['end'] : $last['end'];
            $merged[] = $last;
        }

        return $merged;
    }

    private function withIdleSegments(array $activeSegments, Carbon $windowStart, Carbon $windowEnd): array
    {
        if (empty($activeSegments)) {
            return [[
                'type' => 'idle',
                'start' => $windowStart->copy(),
                'end' => $windowEnd->copy(),
            ]];
        }

        $segments = [];
        $cursor = $windowStart->copy();

        foreach ($activeSegments as $active) {
            if ($active['start']->greaterThan($cursor)) {
                $segments[] = [
                    'type' => 'idle',
                    'start' => $cursor->copy(),
                    'end' => $active['start']->copy(),
                ];
            }

            $segments[] = [
                'type' => 'active',
                'start' => $active['start']->copy(),
                'end' => $active['end']->copy(),
            ];

            $cursor = $active['end']->copy();
        }

        if ($cursor->lessThan($windowEnd)) {
            $segments[] = [
                'type' => 'idle',
                'start' => $cursor->copy(),
                'end' => $windowEnd->copy(),
            ];
        }

        return $segments;
    }
}
