<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // 1) Ajout colonne mode si pas encore là
        Schema::table('transport_rates', function (Blueprint $table) {
            if (!Schema::hasColumn('transport_rates', 'mode')) {
                $table->string('mode', 30)->default('affretement')->index();
            }
        });

        // 2) Sécurise les lignes existantes
        DB::table('transport_rates')->whereNull('mode')->update(['mode' => 'affretement']);

        /**
         * 3) DROP des anciennes contraintes UNIQUE si elles existent
         * On ne peut pas faire confiance au nom.
         * => On drop toutes les uniques qui contiennent (year, department_code, pallet_count)
         */
        DB::statement("
DO $$
DECLARE c RECORD;
BEGIN
    FOR c IN
        SELECT conname
        FROM pg_constraint
        WHERE conrelid = 'transport_rates'::regclass
          AND contype = 'u'
          AND pg_get_constraintdef(oid) ILIKE '%(year, department_code, pallet_count)%'
    LOOP
        EXECUTE format('ALTER TABLE transport_rates DROP CONSTRAINT %I', c.conname);
    END LOOP;
END $$;
        ");

        // 4) Crée la nouvelle contrainte unique multi-mode
        Schema::table('transport_rates', function (Blueprint $table) {
            $table->unique(
                ['mode', 'year', 'department_code', 'pallet_count', 'max_kg'],
                'transport_rates_unique'
            );
        });
    }

    public function down(): void
    {
        // Drop nouvelle contrainte unique si existe
        DB::statement("ALTER TABLE transport_rates DROP CONSTRAINT IF EXISTS transport_rates_unique;");

        // Restaure une contrainte unique classique (optionnelle)
        Schema::table('transport_rates', function (Blueprint $table) {
            $table->unique(['year', 'department_code', 'pallet_count']);
            // rollback strict optionnel
            // $table->dropColumn('mode');
        });
    }
};


