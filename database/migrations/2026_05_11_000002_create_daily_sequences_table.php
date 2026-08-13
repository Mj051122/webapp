<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('daily_sequences')) {
            Schema::create('daily_sequences', function (Blueprint $table) {
                $table->id();
                $table->date('sequence_date')->unique();
                $table->unsignedInteger('last_number')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_sequences');
    }
};
