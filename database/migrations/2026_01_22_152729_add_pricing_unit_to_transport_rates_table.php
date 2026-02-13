<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transport_rates', function (Blueprint $table) {
            $table->string('pricing_unit')->default('FORFAIT')->after('price_ht');
        });
    }

    public function down(): void
    {
        Schema::table('transport_rates', function (Blueprint $table) {
            $table->dropColumn('pricing_unit');
        });
    }
};
