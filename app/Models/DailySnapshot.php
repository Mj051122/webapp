<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class DailySnapshot extends Model
{
    protected $fillable = [
        'snapshot_date',
        'total_orders',
        'total_revenue',
        'served_orders',
        'cancelled_orders',
        'avg_order_value',
        'avg_handle_time_seconds',
        'dine_in_count',
        'take_out_count',
        'cash_count',
        'cashless_count',
    ];

    protected $casts = [
        'snapshot_date' => 'date',
        'total_revenue' => 'decimal:2',
        'avg_order_value' => 'decimal:2',
    ];

    public static function buildForDate(Carbon $date): self
    {
        $orders = Order::query()->whereDate('created_at', $date);
        $totalOrders = (clone $orders)->count();
        $totalRevenue = (float) (clone $orders)->where('status', 'Served')->sum('total');
        $servedOrders = (clone $orders)->where('status', 'Served')->count();
        $cancelledOrders = (clone $orders)->where('status', 'Cancelled')->count();
        $avgHandleTime = (int) round((float) (clone $orders)
            ->whereNotNull('handle_time_seconds')
            ->avg('handle_time_seconds'));

        return self::updateOrCreate(
            ['snapshot_date' => $date->toDateString()],
            [
                'total_orders' => $totalOrders,
                'total_revenue' => $totalRevenue,
                'served_orders' => $servedOrders,
                'cancelled_orders' => $cancelledOrders,
                'avg_order_value' => $totalOrders > 0 ? round($totalRevenue / $totalOrders, 2) : 0,
                'avg_handle_time_seconds' => $avgHandleTime,
                'dine_in_count' => (clone $orders)->where('order_type', 'Dine In')->count(),
                'take_out_count' => (clone $orders)->where('order_type', 'Take Out')->count(),
                'cash_count' => (clone $orders)->where('payment_method', 'Cash')->count(),
                'cashless_count' => (clone $orders)->where('payment_method', 'Cashless')->count(),
            ]
        );
    }
}
