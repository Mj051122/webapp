<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'queue_number', 'order_date', 'order_type', 'payment_method',
        'payment_status', 'payment_reference', 'payment_proof_image',
        'paid_at', 'verified_by', 'customer_name', 'tracking_code',
        'status', 'handled_at', 'handle_time_seconds', 'total',
        'prepared_at', 'ready_at', 'served_at', 'cancelled_at',
        'prepared_by', 'ready_by', 'served_by', 'cancelled_by',
        'assigned_to', 'assigned_by', 'assigned_at', 'stock_restored_at',
    ];

    protected $casts = [
        'order_date' => 'date',
        'paid_at' => 'datetime',
        'handled_at' => 'datetime',
        'handle_time_seconds' => 'integer',
        'total' => 'decimal:2',
        'prepared_at' => 'datetime',
        'ready_at' => 'datetime',
        'served_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'assigned_at' => 'datetime',
        'stock_restored_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function servedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'served_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('created_at', today());
    }

    public function scopeThisWeek(Builder $query): Builder
    {
        return $query->whereBetween('created_at', [
            now()->subDays(6)->startOfDay(),
            now(),
        ]);
    }

    public function scopeThisMonth(Builder $query): Builder
    {
        return $query->whereBetween('created_at', [
            now()->subMonth()->startOfDay(),
            now(),
        ]);
    }

    public function scopeForRange(Builder $query, string $range): Builder
    {
        return match ($range) {
            '1d' => $query->today(),
            '1m' => $query->thisMonth(),
            default => $query->thisWeek(),
        };
    }

    public function getHandleTimeAttribute(): ?string
    {
        if ($this->handle_time_seconds === null) {
            return null;
        }

        $minutes = intdiv($this->handle_time_seconds, 60);
        $seconds = $this->handle_time_seconds % 60;

        return sprintf('%dm %02ds', $minutes, $seconds);
    }

    public function markHandled(string $status, ?int $userId = null): void
    {
        $handledAt = now();
        $fields = [
            'status' => $status,
            'handled_at' => $handledAt,
            'handle_time_seconds' => max(0, Carbon::parse($this->created_at)->diffInSeconds($handledAt)),
        ];

        if ($status === 'Served') {
            $fields['served_at'] = $handledAt;
            $fields['served_by'] = $userId;
        }

        if ($status === 'Cancelled') {
            $fields['cancelled_at'] = $handledAt;
            $fields['cancelled_by'] = $userId;
        }

        $this->forceFill($fields)->save();
    }

    public function restoreStockItems(?int $userId = null): bool
    {
        if ($this->stock_restored_at !== null) {
            return false;
        }

        $this->loadMissing('items');

        foreach ($this->items as $item) {
            $product = Product::withTrashed()
                ->whereKey($item->product_id)
                ->lockForUpdate()
                ->first();

            if (! $product) {
                continue;
            }

            $previousStock = (int) $product->stock_quantity;
            $product->increment('stock_quantity', $item->qty);
            $product->refresh();

            StockMovement::create([
                'product_id' => $product->id,
                'type' => 'restoration',
                'quantity' => $item->qty,
                'previous_stock' => $previousStock,
                'new_stock' => (int) $product->stock_quantity,
                'reason' => 'Order cancellation stock restoration',
                'reference_type' => self::class,
                'reference_id' => $this->id,
                'created_by' => $userId,
            ]);
        }

        $this->forceFill(['stock_restored_at' => now()])->save();

        return true;
    }
}
