<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_sessions')) {
            return;
        }

        Schema::create('order_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('orders_handled')->default(0);
            $table->timestamps();

            $table->index(['agent_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_sessions');
    }
};
