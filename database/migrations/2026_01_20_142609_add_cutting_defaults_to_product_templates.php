<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('product_templates', function (Blueprint $table) {
            // Temps machine estimé par la machine, pour 1 plaque (en secondes)
            $table->unsignedInteger('cut_time_per_sheet_seconds')->nullable()->after('base_price');

            // Calage / manipulation par plaque (chargement + déchargement + décorticage) (en minutes)
            $table->decimal('cut_setup_minutes_per_sheet', 6, 2)->nullable()->after('cut_time_per_sheet_seconds');

            // Note interne (optionnel)
            $table->string('cut_time_note')->nullable()->after('cut_setup_minutes_per_sheet');
        });
    }

    public function down(): void
    {
        Schema::table('product_templates', function (Blueprint $table) {
            $table->dropColumn([
                'cut_time_per_sheet_seconds',
                'cut_setup_minutes_per_sheet',
                'cut_time_note'
            ]);
        });
    }
};
