<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->string('current_step', 50)->nullable()->after('status');
            $table->json('prepress_data')->nullable()->after('current_step');
            $table->json('labor_data')->nullable()->after('prepress_data');
            $table->json('packaging_data')->nullable()->after('labor_data');
            $table->json('consumables_data')->nullable()->after('packaging_data');
            $table->timestamp('last_progress_at')->nullable()->after('consumables_data');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn([
                'current_step',
                'prepress_data',
                'labor_data',
                'packaging_data',
                'consumables_data',
                'last_progress_at',
            ]);
        });
    }
};