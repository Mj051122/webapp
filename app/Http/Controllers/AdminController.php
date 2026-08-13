<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\ActivityLogger;

class AdminController extends Controller
{
    private const LOGIN_ERROR_MESSAGE = 'Invalid username or password.';

    public function login(Request $request)
    {
        if (Auth::check() && Auth::user()->isActive() && $this->canAccessStaffPortal(Auth::user())) {
            return redirect($this->defaultStaffPortalUrl(Auth::user()));
        }

        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return view('admin.login', [
            'portalCards' => $this->staffPortalCards(),
            'selectedPortal' => $this->selectedPortal($request),
            'bestSellerCards' => $this->staffLoginBestSellerCards(),
        ]);
    }

    public function authenticate(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $selectedPortal = $this->selectedPortal($request);
        $credentials = $request->only('username', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return redirect()
                ->route('admin.login', ['portal' => $selectedPortal])
                ->withInput($request->only('username'))
                ->withErrors(['credentials' => self::LOGIN_ERROR_MESSAGE]);
        }

        $request->session()->regenerate();

        if (! Auth::user()->isActive() || ! $this->canAccessStaffPortal(Auth::user())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('admin.login', ['portal' => $selectedPortal])
                ->withInput($request->only('username'))
                ->withErrors(['credentials' => self::LOGIN_ERROR_MESSAGE]);
        }

        if (! $this->canAccessSelectedPortal(Auth::user(), $selectedPortal)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('admin.login', ['portal' => $selectedPortal])
                ->withInput($request->only('username'))
                ->withErrors(['credentials' => self::LOGIN_ERROR_MESSAGE]);
        }

        ActivityLogger::log('login', Auth::user()->name . ' signed in.', Auth::user(), $request);

        return redirect($this->staffPortalUrl($selectedPortal));
    }

    private function canAccessStaffPortal($user): bool
    {
        return $user->hasAnyRole([
            'Super Admin',
            'Admin',
            'Manager',
            'Cashier',
            'Kitchen Staff',
            'Cook',
            'Inventory Staff',
            'admin',
        ]);
    }

    private function defaultStaffPortalUrl($user): string
    {
        return match (true) {
            $user->hasAnyRole(['Super Admin', 'Admin', 'admin']) => route('admin.dashboard'),
            $user->hasRole('Manager') => route('manager.dashboard'),
            $user->hasRole('Cashier') => route('cashier.dashboard'),
            $user->hasAnyRole(['Kitchen Staff', 'Cook']) => route('kitchen.dashboard'),
            $user->hasRole('Inventory Staff') => route('inventory.dashboard'),
            default => route('admin.login'),
        };
    }

    private function canAccessSelectedPortal($user, string $portal): bool
    {
        $roles = match ($portal) {
            'admin' => ['Super Admin', 'Admin', 'admin'],
            'manager' => ['Manager'],
            'cashier' => ['Cashier'],
            'kitchen' => ['Kitchen Staff', 'Cook'],
            'inventory' => ['Inventory Staff'],
            default => [],
        };

        return $roles !== [] && $user->hasAnyRole($roles);
    }

    private function staffPortalUrl(string $portal): string
    {
        return match ($portal) {
            'admin' => route('admin.dashboard'),
            'manager' => route('manager.dashboard'),
            'cashier' => route('cashier.dashboard'),
            'kitchen' => route('kitchen.dashboard'),
            'inventory' => route('inventory.dashboard'),
            default => route('admin.login'),
        };
    }

    private function selectedPortal(Request $request): string
    {
        $portal = (string) old('portal', $request->input('portal', $request->query('portal', 'admin')));

        return array_key_exists($portal, $this->staffPortalCards()) ? $portal : 'admin';
    }

    private function staffPortalCards(): array
    {
        return [
            'admin' => [
                'title' => 'Admin Portal',
                'icon' => 'fa-user-shield',
                'description' => 'Manage users, roles, permissions, activity logs, and system settings.',
            ],
            'manager' => [
                'title' => 'Manager Portal',
                'icon' => 'fa-chart-line',
                'description' => 'Monitor orders, queue status, sales reports, and staff performance.',
            ],
            'cashier' => [
                'title' => 'Cashier Portal',
                'icon' => 'fa-cash-register',
                'description' => 'Verify payments, serve ready orders, and print receipts.',
            ],
            'kitchen' => [
                'title' => 'Kitchen / Cook Portal',
                'icon' => 'fa-fire-burner',
                'description' => 'View new orders, prepare meals, and mark orders as ready.',
            ],
            'inventory' => [
                'title' => 'Inventory Portal',
                'icon' => 'fa-boxes-stacked',
                'description' => 'Manage menu items, categories, stock levels, and stock movements.',
            ],
        ];
    }

    private function staffLoginBestSellerCards(): array
    {
        try {
            $products = Product::with('category')
                ->where('is_bestseller', true)
                ->where('is_available', true)
                ->orderBy('name')
                ->limit(8)
                ->get();
        } catch (\Throwable) {
            return $this->fallbackBestSellerCards();
        }

        if ($products->isEmpty()) {
            return $this->fallbackBestSellerCards();
        }

        return $products->map(fn (Product $product): array => [
            'name' => $product->name,
            'category' => $product->category?->name ?? 'Menu Item',
            'price' => number_format((float) $product->price, 2),
            'image_url' => $product->image_url ?: \App\Models\Category::DEFAULT_IMAGE_URL,
        ])->all();
    }

    private function fallbackBestSellerCards(): array
    {
        return [
            [
                'name' => 'Classic Streak Burger',
                'category' => 'Burgers',
                'price' => '79.00',
                'image_url' => 'https://cdn-icons-png.flaticon.com/512/3075/3075977.png',
            ],
            [
                'name' => '2pc Fried Chicken',
                'category' => 'Chicken Meals',
                'price' => '149.00',
                'image_url' => 'https://cdn-icons-png.flaticon.com/512/1046/1046751.png',
            ],
            [
                'name' => 'Mango Shake',
                'category' => 'Drinks',
                'price' => '79.00',
                'image_url' => 'https://cdn-icons-png.flaticon.com/512/2405/2405506.png',
            ],
            [
                'name' => 'Sundae',
                'category' => 'Desserts',
                'price' => '49.00',
                'image_url' => 'https://cdn-icons-png.flaticon.com/512/3075/3075931.png',
            ],
        ];
    }

    public function dashboard(Request $request)
    {
        $range = $this->normalizeDashboardRange($request->query('range', '1d'));
        $offset = $this->normalizeDashboardOffset($request->query('offset', 0));

        return view('admin.dashboard', $this->dashboardPayload($range, $offset));
    }

    public function dashboardRange(Request $request): JsonResponse
    {
        $range = $this->normalizeDashboardRange($request->query('range', '1d'));
        $offset = $this->normalizeDashboardOffset($request->query('offset', 0));

        return response()->json($this->dashboardPayload($range, $offset));
    }

    private function dashboardPayload(string $range, int $offset = 0): array
    {
        $period = $this->dashboardPeriod($range, $offset);
        $stats = $this->dashboardStats($period['start'], $period['end']);
        $previousStats = $this->dashboardStats($period['previous_start'], $period['previous_end']);
        $changes = collect($stats)->mapWithKeys(fn ($value, $key) => [
            $key => $this->formatDashboardChange((float) $value, (float) ($previousStats[$key] ?? 0)),
        ])->all();

        return [
            'activeRange' => $range,
            'rangeLabel' => $period['comparison_label'],
            'periodLabel' => $period['period_label'],
            'periodOffset' => $offset,
            'stats' => $stats,
            'changes' => $changes,
            'analytics' => $this->dashboardAnalytics($period['start'], $period['end'], $range),
        ];
    }

    private function dashboardStats(Carbon $start, Carbon $end): array
    {
        $orders = Order::query()->whereBetween('created_at', [$start, $end]);
        $totalOrders = (clone $orders)->count();
        $servedOrders = (clone $orders)->where('status', 'Served')->count();
        $revenue = (float) (clone $orders)->where('status', 'Served')->sum('total');
        $avgHandleTime = (int) round((float) (clone $orders)
            ->where('status', 'Served')
            ->whereNotNull('handle_time_seconds')
            ->avg('handle_time_seconds'));

        return [
            'revenue' => $revenue,
            'total_orders' => $totalOrders,
            'served_orders' => $servedOrders,
            'pending_orders' => (clone $orders)->where('status', 'Pending')->count(),
            'cancelled_orders' => (clone $orders)->where('status', 'Cancelled')->count(),
            'avg_order_value' => $servedOrders > 0 ? round($revenue / $servedOrders, 2) : 0,
            'avg_handle_time' => $avgHandleTime,
            'low_stock_products' => Product::query()
                ->where('is_available', true)
                ->where('stock_quantity', '>', 0)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->count(),
        ];
    }

    private function dashboardAnalytics(Carbon $start, Carbon $end, string $range): array
    {
        $statusLabels = ['Pending', 'Preparing', 'Ready', 'Served', 'Cancelled'];
        $orderTypeLabels = ['Dine In', 'Take Out'];
        $paymentLabels = ['Cash', 'Cashless'];
        $baseRange = Order::query()->whereBetween('created_at', [$start, $end]);

        $statusCounts = (clone $baseRange)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $orderTypeCounts = (clone $baseRange)
            ->select('order_type', DB::raw('COUNT(*) as total'))
            ->groupBy('order_type')
            ->pluck('total', 'order_type');

        $paymentCounts = (clone $baseRange)
            ->select('payment_method', DB::raw('COUNT(*) as total'))
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method');

        $trend = $this->dashboardTrend($start, $end, $range);
        $topProducts = $this->dashboardTopProducts($start, $end);

        return [
            'trend' => [
                'labels' => $trend->pluck('label')->values(),
                'orders' => $trend->pluck('orders')->values(),
                'revenue' => $trend->pluck('revenue')->values(),
            ],
            'statuses' => [
                'labels' => $statusLabels,
                'values' => collect($statusLabels)->map(fn ($status) => (int) ($statusCounts[$status] ?? 0))->values(),
            ],
            'orderTypes' => [
                'labels' => $orderTypeLabels,
                'values' => collect($orderTypeLabels)->map(fn ($type) => (int) ($orderTypeCounts[$type] ?? 0))->values(),
            ],
            'payments' => [
                'labels' => $paymentLabels,
                'values' => collect($paymentLabels)->map(fn ($method) => (int) ($paymentCounts[$method] ?? 0))->values(),
            ],
            'topProducts' => $topProducts,
            'handleTime' => $this->dashboardHandleTime($start, $end),
            'liveQueue' => $this->dashboardLiveQueue($start, $end),
        ];
    }

    private function dashboardTrend(Carbon $start, Carbon $end, string $range)
    {
        if ($range === '1d') {
            $cursor = $start->copy()->startOfHour();
            $hours = collect();

            while ($cursor->lessThanOrEqualTo($end)) {
                $slot = $cursor->copy();
                $slotEnd = $slot->copy()->endOfHour()->min($end);

                $hours->push([
                    'label' => $slot->format('g A'),
                    'orders' => Order::whereBetween('created_at', [$slot, $slotEnd])->count(),
                    'revenue' => (float) Order::whereBetween('created_at', [$slot, $slotEnd])
                        ->where('status', 'Served')
                        ->sum('total'),
                ]);

                $cursor->addHour();
            }

            return $hours;
        }

        if ($range === '1y') {
            $cursor = $start->copy()->startOfMonth();
            $months = collect();

            while ($cursor->lessThanOrEqualTo($end)) {
                $monthStart = $cursor->copy()->startOfMonth();
                $monthEnd = $cursor->copy()->endOfMonth()->min($end);

                $months->push([
                    'label' => $monthStart->format('M'),
                    'orders' => Order::whereBetween('created_at', [$monthStart, $monthEnd])->count(),
                    'revenue' => (float) Order::whereBetween('created_at', [$monthStart, $monthEnd])
                        ->where('status', 'Served')
                        ->sum('total'),
                ]);

                $cursor->addMonthNoOverflow();
            }

            return $months;
        }

        $cursor = $start->copy()->startOfDay();
        $days = collect();

        while ($cursor->lessThanOrEqualTo($end)) {
            $date = $cursor->copy();

            $days->push([
                'label' => $date->format('M j'),
                'orders' => Order::whereBetween('created_at', [$date, $date->copy()->endOfDay()->min($end)])->count(),
                'revenue' => (float) Order::whereBetween('created_at', [$date, $date->copy()->endOfDay()->min($end)])
                    ->where('status', 'Served')
                    ->sum('total'),
            ]);

            $cursor->addDay();
        }

        return $days;
    }

    private function dashboardTopProducts(Carbon $start, Carbon $end)
    {
        $products = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->whereBetween('orders.created_at', [$start, $end])
            ->where('orders.status', 'Served')
            ->select(
                DB::raw('COALESCE(order_items.product_name, "Unknown item") as name'),
                DB::raw('SUM(order_items.qty) as units_sold'),
                DB::raw('SUM(order_items.subtotal) as revenue'),
                DB::raw("COALESCE(MAX(NULLIF(order_items.product_image, '')), MAX(NULLIF(products.image_url, ''))) as image_url")
            )
            ->groupBy('order_items.product_name')
            ->orderByDesc('revenue')
            ->limit(7)
            ->get()
            ->map(fn ($product) => [
                'name' => $product->name,
                'units' => (int) $product->units_sold,
                'revenue' => (float) $product->revenue,
                'image_url' => $product->image_url ?: \App\Models\Category::DEFAULT_IMAGE_URL,
            ]);

        $maxRevenue = max(1, (float) $products->max('revenue'));

        return $products->map(function (array $product) use ($maxRevenue) {
            $product['share'] = round(($product['revenue'] / $maxRevenue) * 100, 1);

            return $product;
        })->values();
    }

    private function dashboardHandleTime(Carbon $start, Carbon $end): array
    {
        $buckets = [
            '0-5 min' => 0,
            '5-10 min' => 0,
            '10-20 min' => 0,
            '20+ min' => 0,
        ];

        Order::query()
            ->whereBetween('created_at', [$start, $end])
            ->whereNotNull('handle_time_seconds')
            ->pluck('handle_time_seconds')
            ->each(function (?int $seconds) use (&$buckets) {
                $minutes = ($seconds ?? 0) / 60;

                if ($minutes <= 5) {
                    $buckets['0-5 min']++;
                } elseif ($minutes <= 10) {
                    $buckets['5-10 min']++;
                } elseif ($minutes <= 20) {
                    $buckets['10-20 min']++;
                } else {
                    $buckets['20+ min']++;
                }
            });

        return [
            'labels' => array_keys($buckets),
            'values' => array_values($buckets),
        ];
    }

    private function dashboardLiveQueue(Carbon $start, Carbon $end)
    {
        return Order::with('items.product')
            ->whereBetween('created_at', [$start, $end])
            ->whereNotIn('status', ['Served', 'Cancelled'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'queue_number' => str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT),
                'items_summary' => $order->items->map(fn ($item) => $item->displayName() . ' x' . $item->qty)->filter()->take(3)->implode(', '),
                'order_type' => $order->order_type,
                'payment_method' => $order->payment_method,
                'status' => $order->status,
                'elapsed' => $order->created_at?->diffForHumans(short: true, parts: 1),
            ])->values();
    }

    private function dashboardPeriod(string $range, int $offset = 0): array
    {
        $now = now();

        if ($range === '1d') {
            $anchor = $now->copy()->addDays($offset);
            $start = $anchor->copy()->startOfDay();
            $end = $offset === 0 ? $now : $anchor->copy()->endOfDay();
            $previousStart = $start->copy()->subDay();
            $previousEnd = $end->copy()->subDay();

            return [
                'start' => $start,
                'end' => $end,
                'previous_start' => $previousStart,
                'previous_end' => $previousEnd,
                'comparison_label' => 'vs yesterday',
                'period_label' => $this->dashboardPeriodLabel($start, $end, $range),
            ];
        }

        if ($range === '1m') {
            $anchor = $now->copy()->addMonthsNoOverflow($offset);
            $start = $anchor->copy()->startOfMonth();
            $end = $offset === 0 ? $now : $anchor->copy()->endOfMonth();
            $previousStart = $start->copy()->subMonthNoOverflow()->startOfMonth();
            $previousEnd = $this->matchingPreviousPeriodEnd($start, $end, $previousStart, $previousStart->copy()->endOfMonth());

            return [
                'start' => $start,
                'end' => $end,
                'previous_start' => $previousStart,
                'previous_end' => $previousEnd,
                'comparison_label' => 'vs previous month-to-date',
                'period_label' => $this->dashboardPeriodLabel($start, $end, $range),
            ];
        }

        if ($range === '1y') {
            $anchor = $now->copy()->addYears($offset);
            $start = $anchor->copy()->startOfYear();
            $end = $offset === 0 ? $now : $anchor->copy()->endOfYear();
            $previousStart = $start->copy()->subYear()->startOfYear();
            $previousEnd = $this->matchingPreviousPeriodEnd($start, $end, $previousStart, $previousStart->copy()->endOfYear());

            return [
                'start' => $start,
                'end' => $end,
                'previous_start' => $previousStart,
                'previous_end' => $previousEnd,
                'comparison_label' => 'vs previous year-to-date',
                'period_label' => $this->dashboardPeriodLabel($start, $end, $range),
            ];
        }

        $weekCount = (int) str_replace('w', '', $range);
        $anchor = $now->copy()->addWeeks($offset * $weekCount);
        $calendarWeekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $monthStart = $anchor->copy()->startOfMonth();
        $startCandidate = $calendarWeekStart->copy()->subWeeks($weekCount - 1);
        $start = $startCandidate->greaterThan($monthStart) ? $startCandidate : $monthStart;
        $endCandidate = $start->copy()->addWeeks($weekCount)->subSecond();
        $monthEnd = $anchor->copy()->endOfMonth();
        $end = $offset === 0 ? $now : $endCandidate->min($monthEnd);
        $previousEnd = $start->copy()->subSecond();
        $previousStart = $previousEnd->copy()->subSeconds($start->diffInSeconds($end));

        return [
            'start' => $start,
            'end' => $end,
            'previous_start' => $previousStart,
            'previous_end' => $previousEnd,
            'comparison_label' => $weekCount === 1 ? 'vs previous week' : 'vs previous period',
            'period_label' => $this->dashboardPeriodLabel($start, $end, $range),
        ];
    }

    private function matchingPreviousPeriodEnd(Carbon $start, Carbon $end, Carbon $previousStart, Carbon $previousCapEnd): Carbon
    {
        return $previousStart->copy()
            ->addSeconds($start->diffInSeconds($end))
            ->min($previousCapEnd);
    }

    private function dashboardPeriodLabel(Carbon $start, Carbon $end, string $range): string
    {
        if ($range === '1d') {
            return $start->format('M j, Y');
        }

        if ($range === '1m') {
            return $start->format('F Y');
        }

        if ($range === '1y') {
            return $start->format('Y');
        }

        if ($start->isSameDay($end)) {
            return $start->format('M j, Y');
        }

        return $start->format('M j') . ' - ' . $end->format('M j, Y');
    }

    private function formatDashboardChange(float $current, float $previous): array
    {
        if ($previous == 0.0 && $current > 0) {
            return [
                'value' => null,
                'display' => 'No previous data',
                'direction' => 'neutral',
            ];
        }

        $value = $previous == 0.0
            ? 0.0
            : (($current - $previous) / abs($previous)) * 100;

        return [
            'value' => round($value, 1),
            'display' => ($value >= 0 ? '+' : '') . number_format($value, 1) . '%',
            'direction' => $value >= 0 ? 'up' : 'down',
        ];
    }

    private function normalizeDashboardRange(string $range): string
    {
        return in_array($range, ['1d', '1w', '2w', '3w', '4w', '1m', '1y'], true) ? $range : '1d';
    }

    private function normalizeDashboardOffset($offset): int
    {
        return min(0, max(-120, (int) $offset));
    }

    public function logout(Request $request)
    {
        ActivityLogger::log('logout', Auth::user()?->name . ' signed out.', Auth::user(), $request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function orders(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $type = $request->query('type', 'all');
        $payment = $request->query('payment', 'all');
        $activeStatuses = $this->activeOrderStatuses();
        $activeOrders = $this->applyOrderBoardFilters(
            Order::with('items.product')->whereIn('status', $activeStatuses),
            $search,
            $type,
            $payment
        )
            ->orderBy('created_at')
            ->orderBy('queue_number')
            ->get();

        $orderColumns = collect($activeStatuses)->mapWithKeys(fn (string $status) => [
            $status => $activeOrders->where('status', $status)->values(),
        ]);

        $counts = $this->orderStatusCounts();
        $summary = [
            'active' => $counts['pending'] + $counts['preparing'] + $counts['ready'],
            'visible_active' => $activeOrders->count(),
            'pending' => $counts['pending'],
            'oldest_pending' => Order::where('status', 'Pending')->oldest()->first()?->created_at,
            'has_filters' => $search !== '' || $type !== 'all' || $payment !== 'all',
        ];

        return view('admin.orders', compact('orderColumns', 'activeStatuses', 'counts', 'summary', 'search', 'type', 'payment'));
    }

    public function updateOrderStatus(Request $request, \App\Models\Order $order)
    {
        $request->validate([
            'status' => 'required|in:Pending,Preparing,Ready,Served,Cancelled',
        ]);

        $this->authorizeOrderStatusUpdate($request->status);
        $this->assertAllowedStatusTransition($order, $request->status);

        if ($request->status === 'Cancelled' && $order->status !== 'Cancelled') {
            DB::transaction(function () use ($order, $request) {
                $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                $order->restoreStockItems(Auth::id());
                $order->markHandled($request->status, Auth::id());
                ActivityLogger::log('order cancelled', 'Order #' . str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) . ' was cancelled.', $order, $request);
            });
        } elseif (in_array($request->status, ['Served', 'Cancelled'], true)) {
            $fields = [];

            if ($request->status === 'Served' && $order->payment_method === 'Cash') {
                $fields = [
                    'payment_status' => 'paid',
                    'paid_at' => now(),
                    'verified_by' => Auth::id(),
                ];
            }

            $order->forceFill($fields)->save();
            $order->markHandled($request->status, Auth::id());
            ActivityLogger::log('order status changed', 'Order #' . str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) . ' was marked ' . $request->status . '.', $order, $request);
        } else {
            $fields = [
                'status' => $request->status,
                'handled_at' => null,
                'handle_time_seconds' => null,
            ];

            if ($request->status === 'Preparing') {
                $fields['prepared_at'] = now();
                $fields['prepared_by'] = Auth::id();
            }

            if ($request->status === 'Ready') {
                $fields['ready_at'] = now();
                $fields['ready_by'] = Auth::id();
            }

            $order->update($fields);
            ActivityLogger::log('order status changed', 'Order #' . str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) . ' was moved to ' . $request->status . '.', $order, $request);
        }

        // Dispatch order processing to queue
        \App\Jobs\ProcessOrderQueue::dispatch($order);

        $order = $order->fresh('items.product');
        $message = 'Order #' . str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT) . ' updated to ' . $request->status;

        if ($request->expectsJson() || $request->ajax()) {
            $isTerminal = in_array($order->status, ['Served', 'Cancelled'], true);

            return response()->json([
                'success' => true,
                'message' => $message,
                'order' => $this->orderJsonPayload($order),
                'counts' => $this->orderStatusCounts(),
                'target_status' => $order->status,
                'is_terminal' => $isTerminal,
                'order_html' => $isTerminal ? null : view('admin.orders._ticket', compact('order'))->render(),
            ]);
        }

        // Preserve the filter in the redirect
        $filter = $request->query('filter', 'all');
        $redirectRoute = route('admin.orders');
        if ($filter !== 'all') {
            $redirectRoute = route('admin.orders') . '?filter=' . urlencode($filter);
        }

        return redirect($redirectRoute)->with('success', $message);
    }

    public function products(Request $request)
    {
        $selectedCategory = $request->query('category', 'all');
        $productSort = $request->query('sort', 'category');
        $categories = \App\Models\Category::withCount('products')->orderBy('sort_order')->orderBy('name')->get();
        $totalProducts = \App\Models\Product::count();
        $productsQuery = \App\Models\Product::with('category');

        if ($selectedCategory !== 'all') {
            $productsQuery->where('category_id', $selectedCategory);
        }

        match ($productSort) {
            'name' => $productsQuery->orderBy('name'),
            'price_high' => $productsQuery->orderByDesc('price')->orderBy('name'),
            'price_low' => $productsQuery->orderBy('price')->orderBy('name'),
            default => $productsQuery
                ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
                ->select('products.*')
                ->orderBy('categories.sort_order')
                ->orderBy('categories.name')
                ->orderBy('products.name'),
        };

        $products = $productsQuery->get();

        return view('admin.products', compact('products', 'categories', 'selectedCategory', 'productSort', 'totalProducts'));
    }

    public function categories()
    {
        $categories = \App\Models\Category::withCount('products')->orderBy('sort_order')->get();
        return view('admin.categories', compact('categories'));
    }

    public function allOrders(Request $request)
    {
        $statusOptions = $this->orderHistoryStatusOptions();
        $typeOptions = $this->orderHistoryTypeOptions();
        $paymentOptions = $this->orderHistoryPaymentOptions();
        $rangeOptions = $this->orderHistoryRangeOptions();

        $search = trim((string) $request->query('q', ''));
        $status = $this->normalizeOrderHistoryFilter($request->query('status', 'all'), array_keys($statusOptions));
        $type = $this->normalizeOrderHistoryFilter($request->query('type', 'all'), array_keys($typeOptions));
        $payment = $this->normalizeOrderHistoryFilter($request->query('payment', 'all'), array_keys($paymentOptions));
        $range = array_key_exists((string) $request->query('range'), $rangeOptions) ? (string) $request->query('range') : null;
        $from = $this->normalizeDateInput($request->query('from'));
        $to = $this->normalizeDateInput($request->query('to'));

        if ($range && (! $request->filled('from') || ! $request->filled('to'))) {
            $from = $rangeOptions[$range]['from'];
            $to = $rangeOptions[$range]['to'];
        }

        $query = $this->applyOrderHistoryFilters(
            Order::with('items.product')->whereIn('status', ['Served', 'Cancelled']),
            $search,
            $from,
            $to,
            $status,
            $type,
            $payment
        );

        $summaryBase = clone $query;
        $servedSummary = (clone $summaryBase)->where('status', 'Served');
        $cancelledSummary = (clone $summaryBase)->where('status', 'Cancelled');

        $summary = [
            'total_count' => (clone $summaryBase)->count(),
            'served_count' => (clone $servedSummary)->count(),
            'revenue' => (float) (clone $servedSummary)->sum('total'),
            'avg_handle_time' => (int) round((float) (clone $servedSummary)->whereNotNull('handle_time_seconds')->avg('handle_time_seconds')),
            'cancelled_count' => (clone $cancelledSummary)->count(),
            'latest_order' => (clone $summaryBase)
                ->orderByRaw('COALESCE(handled_at, updated_at) DESC')
                ->latest()
                ->first(),
        ];

        $orders = $query
            ->orderByRaw('COALESCE(handled_at, updated_at) DESC')
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $ordersByDate = $orders->getCollection()->groupBy(fn (Order $order) => ($order->handled_at ?? $order->updated_at)->toDateString());

        return view('admin.all-orders', compact(
            'orders',
            'ordersByDate',
            'summary',
            'search',
            'from',
            'to',
            'status',
            'type',
            'payment',
            'range',
            'statusOptions',
            'typeOptions',
            'paymentOptions',
            'rangeOptions'
        ));
    }

    private function activeOrderStatuses(): array
    {
        return ['Pending', 'Preparing', 'Ready'];
    }

    private function authorizeOrderStatusUpdate(string $status): void
    {
        if ($status === 'Cancelled') {
            abort_unless(Auth::user()?->can('cancel orders'), 403);

            return;
        }

        if ($status === 'Served') {
            abort_unless(Auth::user()?->can('serve orders'), 403);

            return;
        }

        abort_unless(Auth::user()?->can('update order status'), 403);
    }

    private function assertAllowedStatusTransition(Order $order, string $targetStatus): void
    {
        $allowed = match ($order->status) {
            'Pending' => ['Preparing', 'Cancelled'],
            'Preparing' => ['Ready', 'Cancelled'],
            'Ready' => ['Served', 'Cancelled'],
            default => [],
        };

        abort_unless(in_array($targetStatus, $allowed, true), 422, 'This order status transition is not allowed.');
    }

    private function applyOrderBoardFilters(Builder $query, string $search, string $type, string $payment): Builder
    {
        if ($type !== 'all') {
            $query->where('order_type', $type);
        }

        if ($payment !== 'all') {
            $query->where('payment_method', $payment);
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('customer_name', 'like', '%' . $search . '%')
                    ->orWhere('queue_number', 'like', '%' . ltrim($search, '#') . '%')
                    ->orWhereHas('items', fn (Builder $itemQuery) => $itemQuery->where('product_name', 'like', '%' . $search . '%'))
                    ->orWhereHas('items.product', fn (Builder $productQuery) => $productQuery->where('name', 'like', '%' . $search . '%'));
            });
        }

        return $query;
    }

    private function applyOrderHistoryFilters(
        Builder $query,
        string $search,
        ?string $from,
        ?string $to,
        string $status,
        string $type,
        string $payment
    ): Builder {
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($type !== 'all') {
            $query->where('order_type', $type);
        }

        if ($payment !== 'all') {
            $query->where('payment_method', $payment);
        }

        if ($from) {
            $query->where(function (Builder $dateQuery) use ($from) {
                $dateQuery
                    ->whereDate('handled_at', '>=', $from)
                    ->orWhere(function (Builder $fallbackDateQuery) use ($from) {
                        $fallbackDateQuery
                            ->whereNull('handled_at')
                            ->whereDate('updated_at', '>=', $from);
                    });
            });
        }

        if ($to) {
            $query->where(function (Builder $dateQuery) use ($to) {
                $dateQuery
                    ->whereDate('handled_at', '<=', $to)
                    ->orWhere(function (Builder $fallbackDateQuery) use ($to) {
                        $fallbackDateQuery
                            ->whereNull('handled_at')
                            ->whereDate('updated_at', '<=', $to);
                    });
            });
        }

        if ($search !== '') {
            $queueSearch = ltrim(ltrim($search, '#'), '0') ?: ltrim($search, '#');

            $query->where(function (Builder $searchQuery) use ($search, $queueSearch) {
                $searchQuery->where('customer_name', 'like', '%' . $search . '%')
                    ->orWhere('queue_number', 'like', '%' . $queueSearch . '%')
                    ->orWhereHas('items', fn (Builder $itemQuery) => $itemQuery->where('product_name', 'like', '%' . $search . '%'))
                    ->orWhereHas('items.product', fn (Builder $productQuery) => $productQuery->where('name', 'like', '%' . $search . '%'));
            });
        }

        return $query;
    }

    private function orderHistoryStatusOptions(): array
    {
        return [
            'all' => 'All terminal',
            'Served' => 'Served',
            'Cancelled' => 'Cancelled',
        ];
    }

    private function orderHistoryTypeOptions(): array
    {
        return [
            'all' => 'All types',
            'Dine In' => 'Dine In',
            'Take Out' => 'Take Out',
        ];
    }

    private function orderHistoryPaymentOptions(): array
    {
        return [
            'all' => 'All payments',
            'Cash' => 'Cash',
            'Cashless' => 'Online Payment',
        ];
    }

    private function orderHistoryRangeOptions(): array
    {
        $today = now();

        return [
            'today' => [
                'label' => 'Today',
                'short' => 'Today',
                'from' => $today->copy()->startOfDay()->toDateString(),
                'to' => $today->copy()->toDateString(),
            ],
            'week' => [
                'label' => 'Week',
                'short' => 'Week',
                'from' => $today->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
                'to' => $today->copy()->toDateString(),
            ],
            'month' => [
                'label' => 'Month',
                'short' => 'Month',
                'from' => $today->copy()->startOfMonth()->toDateString(),
                'to' => $today->copy()->toDateString(),
            ],
            'year' => [
                'label' => 'Year',
                'short' => 'Year',
                'from' => $today->copy()->startOfYear()->toDateString(),
                'to' => $today->copy()->toDateString(),
            ],
        ];
    }

    private function normalizeOrderHistoryFilter(mixed $value, array $allowed): string
    {
        $value = (string) $value;

        return in_array($value, $allowed, true) ? $value : 'all';
    }

    private function normalizeDateInput(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function orderStatusCounts(): array
    {
        $statusCounts = Order::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'all' => Order::count(),
            'pending' => (int) ($statusCounts['Pending'] ?? 0),
            'preparing' => (int) ($statusCounts['Preparing'] ?? 0),
            'ready' => (int) ($statusCounts['Ready'] ?? 0),
            'served' => (int) ($statusCounts['Served'] ?? 0),
            'cancelled' => (int) ($statusCounts['Cancelled'] ?? 0),
        ];
    }

    private function orderJsonPayload(Order $order): array
    {
        $nextStatus = $this->nextOrderStatus($order->status);

        return [
            'id' => $order->id,
            'queue_number' => str_pad((string) $order->queue_number, 3, '0', STR_PAD_LEFT),
            'status' => $order->status,
            'status_key' => strtolower($order->status),
            'next_status' => $nextStatus,
            'next_label' => $nextStatus,
            'can_cancel' => ! in_array($order->status, ['Served', 'Cancelled'], true),
            'is_terminal' => in_array($order->status, ['Served', 'Cancelled'], true),
            'handled_at' => $order->handled_at?->format('M j, g:ia'),
            'handle_time' => $order->handle_time ?? '-',
        ];
    }

    private function nextOrderStatus(string $status): ?string
    {
        return match ($status) {
            'Pending' => 'Preparing',
            'Preparing' => 'Ready',
            'Ready' => 'Served',
            default => null,
        };
    }
}
