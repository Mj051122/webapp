<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'order_date')) {
                $table->date('order_date')->nullable()->after('queue_number');
            }

            if (! Schema::hasColumn('orders', 'tracking_code')) {
                $table->string('tracking_code', 32)->nullable()->unique()->after('customer_name');
            }

            if (! Schema::hasColumn('orders', 'payment_status')) {
                $table->string('payment_status', 20)->default('unpaid')->after('payment_method');
            }

            if (! Schema::hasColumn('orders', 'payment_reference')) {
                $table->string('payment_reference')->nullable()->after('payment_status');
            }

            if (! Schema::hasColumn('orders', 'payment_proof_image')) {
                $table->string('payment_proof_image')->nullable()->after('payment_reference');
            }

            if (! Schema::hasColumn('orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('payment_proof_image');
            }

            if (! Schema::hasColumn('orders', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->after('paid_at')->constrained('users')->nullOnDelete();
            }

            foreach (['prepared', 'ready', 'served', 'cancelled'] as $status) {
                if (! Schema::hasColumn('orders', $status . '_at')) {
                    $table->timestamp($status . '_at')->nullable();
                }

                if (! Schema::hasColumn('orders', $status . '_by')) {
                    $table->foreignId($status . '_by')->nullable()->constrained('users')->nullOnDelete();
                }
            }

            if (! Schema::hasColumn('orders', 'assigned_to')) {
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('orders', 'assigned_by')) {
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('orders', 'assigned_at')) {
                $table->timestamp('assigned_at')->nullable();
            }

            if (! Schema::hasColumn('orders', 'stock_restored_at')) {
                $table->timestamp('stock_restored_at')->nullable();
            }
        });

        DB::table('orders')
            ->whereNull('order_date')
            ->update(['order_date' => DB::raw('DATE(created_at)')]);

        $now = now();
        DB::table('orders')
            ->select('id', 'order_date')
            ->orderBy('order_date')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->groupBy('order_date')
            ->each(function ($orders, $date) use ($now) {
                $sequence = 1;

                foreach ($orders as $order) {
                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update(['queue_number' => $sequence]);

                    $sequence++;
                }

                DB::table('daily_sequences')->updateOrInsert(
                    ['sequence_date' => $date],
                    [
                        'last_number' => $sequence - 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            });

        Schema::table('orders', function (Blueprint $table) {
            $table->unique(['order_date', 'queue_number'], 'orders_order_date_queue_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique('orders_order_date_queue_number_unique');
        });
    }
};
