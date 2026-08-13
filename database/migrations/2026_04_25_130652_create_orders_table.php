<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->integer('queue_number');
            $table->enum('order_type', ['Dine In', 'Take Out']);
            $table->enum('payment_method', ['Cash', 'Cashless']);
            $table->string('customer_name')->default('Guest');
            $table->enum('status', ['Pending', 'Preparing', 'Ready', 'Served', 'Cancelled'])->default('Pending');
            $table->decimal('total', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};