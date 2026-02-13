<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
 
    public function up(): void
{
    Schema::table('consumables', function (Blueprint $table) {
        if (!Schema::hasColumn('consumables', 'format')) {
            $table->string('format')->nullable()->after('name');
        }

        // si supplier_id n'existe pas encore
        if (!Schema::hasColumn('consumables', 'supplier_id')) {
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete()->after('unit_price');
        }

        // si tu avais un champ is_active et tu veux le virer
        if (Schema::hasColumn('consumables', 'is_active')) {
            $table->dropColumn('is_active');
        }
    });
}

public function down(): void
{
    Schema::table('consumables', function (Blueprint $table) {
        if (Schema::hasColumn('consumables', 'format')) {
            $table->dropColumn('format');
        }
        if (Schema::hasColumn('consumables', 'supplier_id')) {
            $table->dropConstrainedForeignId('supplier_id');
        }
        // pas de rollback de is_active automatiquement (tu peux le remettre si tu veux)
    });
}

};
