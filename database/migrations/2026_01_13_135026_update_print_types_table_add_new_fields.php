<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_types', function (Blueprint $table) {
            // Ajouter le nouveau champ 'specification'
            $table->string('specification')->nullable()->after('name');
            
            // Ajouter les nouveaux champs
            $table->boolean('mode_prod')->default(false)->after('specification');
            $table->boolean('recto')->default(true)->after('mode_prod');
            $table->boolean('verso')->default(false)->after('recto');
            $table->enum('recto_verso_type', ['identique', 'différent'])->nullable()->after('verso');
        });
        
        // Copier les données de 'method' vers 'specification'
        DB::statement('UPDATE print_types SET specification = method');
        
        // Supprimer l'ancien champ 'method'
        Schema::table('print_types', function (Blueprint $table) {
            $table->dropColumn('method');
        });
    }

    public function down(): void
    {
        Schema::table('print_types', function (Blueprint $table) {
            $table->string('method')->nullable();
            $table->dropColumn(['specification', 'mode_prod', 'recto', 'verso', 'recto_verso_type']);
        });
    }
};
