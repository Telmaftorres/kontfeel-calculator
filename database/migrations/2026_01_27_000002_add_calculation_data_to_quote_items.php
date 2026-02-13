<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quote_items', function (Blueprint $table) {
            $table->json('plates_data')->nullable()->after('dimensions');
            $table->json('print_data')->nullable()->after('plates_data');
            $table->json('cutting_data')->nullable()->after('print_data');
            $table->json('accessories')->nullable()->after('cutting_data');
        });
    }

    public function down(): void
    {
        Schema::table('quote_items', function (Blueprint $table) {
            $table->dropColumn([
                'plates_data',
                'print_data',
                'cutting_data',
                'accessories',
            ]);
        });
    }
};