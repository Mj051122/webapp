<?php

namespace Database\Seeders;

use App\Models\DailySnapshot;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DemoPosOrderSeeder extends Seeder
{
    private const CUSTOMER_NAMES = [
        'Guest',
        'Maria Santos',
        'Juan Dela Cruz',
        'Ana Reyes',
        'Mark Villanueva',
        'Jessa Garcia',
        'Carlo Mendoza',
        'Nina Ramos',
        'Paolo Cruz',
        'Bianca Lim',
        'Rafael Torres',
        'Sofia Aquino',
        'Miguel Castillo',
        'Tricia Navarro',
        'Kevin Tan',
        'Alyssa Mercado',
    ];

    public function run(): void
    {
        if (Product::query()->count() === 0) {
            $this->call(DatabaseSeeder::class);
        }

        $products = Product::query()
            ->where('is_available', true)
            ->orderByDesc('is_bestseller')
            ->orderByDesc('is_sulit')
            ->get();

        if ($products->isEmpty()) {
            $this->command?->warn('Demo POS orders skipped because there are no available products.');
            return;
        }

        $end = now()->endOfDay();
        $start = now()->subMonthsNoOverflow(5)->startOfDay();
        $cursor = $start->copy();
        $createdOrders = 0;
        $touchedDates = [];

        while ($cursor->lessThanOrEqualTo($end)) {
            $date = $cursor->copy();
            $targetOrders = $this->targetOrdersForDate($date);
            $existingOrders = Order::query()->whereDate('created_at', $date)->count();
            $ordersToCreate = max(0, $targetOrders - $existingOrders);

            if ($ordersToCreate > 0) {
                DB::transaction(function () use ($date, $ordersToCreate, $targetOrders, $products, &$createdOrders): void {
                    $nextQueueNumber = ((int) Order::query()
                        ->whereDate('created_at', $date)
                        ->max('queue_number')) + 1;
                    $activeCount = $date->isSameDay(now()) ? min(4, max(2, $this->deterministicInt($date->toDateString() . ':active', 2, 4))) : 0;

                    for ($index = 0; $index < $ordersToCreate; $index++) {
                        $queueNumber = $nextQueueNumber + $index;
                        $status = $this->statusForOrder($date, $queueNumber, $targetOrders, $activeCount);
                        $createdAt = $this->createdAtForOrder($date, $queueNumber, $status);
                        $handleSeconds = $this->handleSecondsForOrder($date, $queueNumber, $status);
                        $handledAt = $handleSeconds === null ? null : $createdAt->copy()->addSeconds($handleSeconds);
                        $updatedAt = $handledAt ?? $this->activeUpdatedAt($createdAt, $status);
                        $lineItems = $this->lineItemsForOrder($products, $date, $queueNumber);
                        $total = round($lineItems->sum('subtotal'), 2);

                        $order = new Order([
                            'queue_number' => $queueNumber,
                            'order_type' => $this->weightedChoice($date->toDateString() . ":{$queueNumber}:type", [
                                'Dine In' => 62,
                                'Take Out' => 38,
                            ]),
                            'payment_method' => $this->weightedChoice($date->toDateString() . ":{$queueNumber}:payment", [
                                'Cash' => 56,
                                'Cashless' => 44,
                            ]),
                            'customer_name' => $this->customerName($date, $queueNumber),
                            'status' => $status,
                            'total' => $total,
                        ]);

                        $order->forceFill([
                            'created_at' => $createdAt,
                            'updated_at' => $updatedAt,
                            'handled_at' => $handledAt,
                            'handle_time_seconds' => $handleSeconds,
                        ])->save();

                        foreach ($lineItems as $lineItem) {
                            $item = new OrderItem([
                                'order_id' => $order->id,
                                'product_id' => $lineItem['product_id'],
                                'qty' => $lineItem['qty'],
                                'price' => $lineItem['price'],
                                'subtotal' => $lineItem['subtotal'],
                            ]);

                            $item->forceFill([
                                'created_at' => $createdAt,
                                'updated_at' => $updatedAt,
                            ])->save();
                        }

                        $createdOrders++;
                    }
                });
            }

            $touchedDates[] = $date->copy();
            $cursor->addDay();
        }

        foreach ($touchedDates as $date) {
            DailySnapshot::buildForDate($date);
        }

        $this->command?->info("Demo POS data ready. Added {$createdOrders} orders from {$start->toDateString()} to {$end->toDateString()}.");
    }

    private function targetOrdersForDate(Carbon $date): int
    {
        $base = $this->deterministicInt($date->toDateString() . ':target', 20, 55);

        if ($date->isWeekend()) {
            $base += $this->deterministicInt($date->toDateString() . ':weekend', 5, 14);
        }

        if ($date->isSameDay(now())) {
            $base = min($base, $this->deterministicInt($date->toDateString() . ':today', 24, 36));
        }

        return min(55, $base);
    }

    private function statusForOrder(Carbon $date, int $queueNumber, int $targetOrders, int $activeCount): string
    {
        if ($date->isSameDay(now()) && $queueNumber > ($targetOrders - $activeCount)) {
            return $this->weightedChoice($date->toDateString() . ":{$queueNumber}:active-status", [
                'Pending' => 45,
                'Preparing' => 35,
                'Ready' => 20,
            ]);
        }

        return $this->weightedChoice($date->toDateString() . ":{$queueNumber}:status", [
            'Served' => 93,
            'Cancelled' => 7,
        ]);
    }

    private function createdAtForOrder(Carbon $date, int $queueNumber, string $status): Carbon
    {
        if ($date->isSameDay(now()) && in_array($status, ['Pending', 'Preparing', 'Ready'], true)) {
            return now()->subMinutes($this->deterministicInt($date->toDateString() . ":{$queueNumber}:active-age", 5, 48));
        }

        $window = $this->weightedChoice($date->toDateString() . ":{$queueNumber}:window", [
            'breakfast' => 10,
            'lunch' => 35,
            'afternoon' => 18,
            'dinner' => 32,
            'late' => 5,
        ]);

        [$startMinute, $endMinute] = match ($window) {
            'breakfast' => [8 * 60, 10 * 60 + 30],
            'lunch' => [11 * 60, 14 * 60],
            'afternoon' => [14 * 60 + 1, 17 * 60],
            'dinner' => [17 * 60 + 30, 20 * 60 + 30],
            default => [20 * 60 + 31, 21 * 60 + 45],
        };

        $minute = $this->deterministicInt($date->toDateString() . ":{$queueNumber}:minute", $startMinute, $endMinute);
        $second = $this->deterministicInt($date->toDateString() . ":{$queueNumber}:second", 0, 59);
        $createdAt = $date->copy()->startOfDay()->addMinutes($minute)->addSeconds($second);

        if ($date->isSameDay(now()) && $createdAt->greaterThan(now()->subHour())) {
            return now()->subMinutes($this->deterministicInt($date->toDateString() . ":{$queueNumber}:today-age", 70, 240));
        }

        return $createdAt;
    }

    private function activeUpdatedAt(Carbon $createdAt, string $status): Carbon
    {
        $minutes = match ($status) {
            'Ready' => 12,
            'Preparing' => 7,
            default => 2,
        };

        $updatedAt = $createdAt->copy()->addMinutes($minutes);

        return $updatedAt->greaterThan(now()) ? now() : $updatedAt;
    }

    private function handleSecondsForOrder(Carbon $date, int $queueNumber, string $status): ?int
    {
        if (! in_array($status, ['Served', 'Cancelled'], true)) {
            return null;
        }

        if ($status === 'Cancelled') {
            return $this->deterministicInt($date->toDateString() . ":{$queueNumber}:cancel-handle", 45, 420);
        }

        $bucket = $this->weightedChoice($date->toDateString() . ":{$queueNumber}:handle-bucket", [
            'fast' => 68,
            'normal' => 24,
            'slow' => 8,
        ]);

        return match ($bucket) {
            'fast' => $this->deterministicInt($date->toDateString() . ":{$queueNumber}:handle", 75, 300),
            'normal' => $this->deterministicInt($date->toDateString() . ":{$queueNumber}:handle", 301, 720),
            default => $this->deterministicInt($date->toDateString() . ":{$queueNumber}:handle", 721, 1500),
        };
    }

    private function lineItemsForOrder(Collection $products, Carbon $date, int $queueNumber): Collection
    {
        $itemCount = (int) $this->weightedChoice($date->toDateString() . ":{$queueNumber}:item-count", [
            1 => 45,
            2 => 28,
            3 => 17,
            4 => 7,
            5 => 3,
        ]);
        $selectedProductIds = [];
        $items = collect();

        for ($line = 0; $line < $itemCount; $line++) {
            $product = $this->weightedProduct($products, $date->toDateString() . ":{$queueNumber}:product:{$line}", $selectedProductIds);
            $selectedProductIds[] = $product->id;
            $qty = (int) $this->weightedChoice($date->toDateString() . ":{$queueNumber}:qty:{$line}", [
                1 => 78,
                2 => 18,
                3 => 4,
            ]);
            $price = (float) $product->price;

            $items->push([
                'product_id' => $product->id,
                'qty' => $qty,
                'price' => $price,
                'subtotal' => round($price * $qty, 2),
            ]);
        }

        return $items;
    }

    private function weightedProduct(Collection $products, string $key, array $excludeIds): Product
    {
        $candidates = $products->reject(fn (Product $product) => in_array($product->id, $excludeIds, true));

        if ($candidates->isEmpty()) {
            $candidates = $products;
        }

        $weights = [];

        foreach ($candidates as $product) {
            $weights[$product->id] = $product->is_bestseller ? 6 : ($product->is_sulit ? 3 : 1);
        }

        $productId = (int) $this->weightedChoice($key, $weights);

        return $products->firstWhere('id', $productId) ?? $products->first();
    }

    private function customerName(Carbon $date, int $queueNumber): string
    {
        if ($this->deterministicInt($date->toDateString() . ":{$queueNumber}:guest", 1, 100) <= 42) {
            return 'Guest';
        }

        $index = $this->deterministicInt($date->toDateString() . ":{$queueNumber}:name", 1, count(self::CUSTOMER_NAMES) - 1);

        return self::CUSTOMER_NAMES[$index];
    }

    private function weightedChoice(string $key, array $weights): string|int
    {
        $totalWeight = array_sum($weights);
        $roll = $this->deterministicInt($key, 1, $totalWeight);
        $running = 0;

        foreach ($weights as $value => $weight) {
            $running += $weight;

            if ($roll <= $running) {
                return is_numeric($value) ? (int) $value : $value;
            }
        }

        $fallback = array_key_first($weights);

        return is_numeric($fallback) ? (int) $fallback : $fallback;
    }

    private function deterministicInt(string $key, int $min, int $max): int
    {
        return $min + (abs(crc32($key)) % (($max - $min) + 1));
    }
}
