<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')
            ->where('key', 'rice')
            ->update(['icon' => 'https://cdn-icons-png.flaticon.com/512/4780/4780045.png']);
    }

    public function down(): void
    {
        DB::table('categories')
            ->where('key', 'rice')
            ->update(['icon' => 'https://cdn-icons-png.flaticon.com/512/2515/2515183.png']);
    }
};
