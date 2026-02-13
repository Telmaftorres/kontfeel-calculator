<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transport_rates', function (Blueprint $table) {
            // mode du transport
            $table->string('mode', 30)->default('affretement')->index()->after('id');

            // pour gérer des grilles qui n'ont pas "palettes"
            $table->integer('min_kg')->nullable()->after('pallet_count');

            // pallet_count peut être null pour pack30 par ex
            $table->integer('pallet_count')->nullable()->change();
        });

        // ⚠️ ta contrainte unique doit changer sinon collision entre modes
        Schema::table('transport_rates', function (Blueprint $table) {
            $table->dropUnique('transport_rates_unique');
        });

        Schema::table('transport_rates', function (Blueprint $table) {
            $table->unique(['mode','year','department_code','pallet_count','max_kg'], 'transport_rates_unique_v2');
        });
    }

    public function down(): void
    {
        Schema::table('transport_rates', function (Blueprint $table) {
            $table->dropUnique('transport_rates_unique_v2');
        });

        Schema::table('transport_rates', function (Blueprint $table) {
            // on remet l'ancienne contrainte
            $table->unique(['year', 'department_code', 'pallet_count'], 'transport_rates_unique');
        });

        Schema::table('transport_rates', function (Blueprint $table) {
            $table->dropColumn('mode');
            $table->dropColumn('min_kg');
            $table->integer('pallet_count')->nullable(false)->change();
        });
    }
};
