<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Mettre une valeur par défaut sur les null existants
        DB::statement("UPDATE product_compositions SET dimension_mode = 'inherit' WHERE dimension_mode IS NULL");

        // 2) Mettre le DEFAULT pour les prochaines insertions
        DB::statement("ALTER TABLE product_compositions ALTER COLUMN dimension_mode SET DEFAULT 'inherit'");

        // 3) (Optionnel) si ta colonne est NOT NULL, on laisse comme ça, c'est OK maintenant.
        // Si elle est nullable, ce n'est pas grave non plus.
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE product_compositions ALTER COLUMN dimension_mode DROP DEFAULT");
    }
};

