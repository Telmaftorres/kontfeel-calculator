<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->integer('sheet_width')->nullable()->after('specification'); // en mm
            $table->integer('sheet_height')->nullable()->after('sheet_width'); // en mm
            $table->decimal('sheet_price', 10, 2)->nullable()->after('sheet_height'); // prix par feuille
        });
    }

    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->dropColumn(['sheet_width', 'sheet_height', 'sheet_price']);
        });
    }
};