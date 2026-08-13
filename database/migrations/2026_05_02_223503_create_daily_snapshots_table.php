<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('daily_snapshots')) {
            return;
        }

        Schema::create('daily_snapshots', function (Blueprint $table) {
            $table->id();
            $table->date('snapshot_date')->unique();
            $table->unsignedInteger('total_orders')->default(0);
            $table->decimal('total_revenue', 10, 2)->default(0);
            $table->unsignedInteger('served_orders')->default(0);
            $table->unsignedInteger('cancelled_orders')->default(0);
            $table->decimal('avg_order_value', 10, 2)->default(0);
            $table->unsignedInteger('avg_handle_time_seconds')->default(0);
            $table->unsignedInteger('dine_in_count')->default(0);
            $table->unsignedInteger('take_out_count')->default(0);
            $table->unsignedInteger('cash_count')->default(0);
            $table->unsignedInteger('cashless_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_snapshots');
    }
};
