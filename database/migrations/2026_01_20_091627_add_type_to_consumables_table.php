<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Si la colonne type existe déjà => on ne fait rien
        if (Schema::hasColumn('consumables', 'type')) {
            return;
        }

        Schema::table('consumables', function (Blueprint $table) {
            $table->string('type', 20)->default('consumable');
        });
    }

    public function down(): void
    {
        // Si la colonne n'existe pas => on ne fait rien
        if (!Schema::hasColumn('consumables', 'type')) {
            return;
        }

        Schema::table('consumables', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};

