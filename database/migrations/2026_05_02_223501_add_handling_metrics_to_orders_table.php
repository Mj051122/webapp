<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'handled_at')) {
                $table->timestamp('handled_at')->nullable()->after('status');
            }

            if (! Schema::hasColumn('orders', 'handle_time_seconds')) {
                $table->unsignedInteger('handle_time_seconds')->nullable()->after('handled_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'handle_time_seconds')) {
                $table->dropColumn('handle_time_seconds');
            }

            if (Schema::hasColumn('orders', 'handled_at')) {
                $table->dropColumn('handled_at');
            }
        });
    }
};
