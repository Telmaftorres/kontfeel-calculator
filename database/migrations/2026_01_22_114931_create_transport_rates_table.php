<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transport_rates', function (Blueprint $table) {
            $table->id();

            $table->integer('year')->index();
            $table->string('department_code', 2)->index();
            $table->string('department_name')->nullable();

            $table->integer('pallet_count')->index(); // 2..29
            $table->integer('max_kg')->nullable();    // 1320..19140
            $table->decimal('price_ht', 10, 4);

            $table->timestamps();

            $table->unique(['year', 'department_code', 'pallet_count'], 'transport_rates_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_rates');
    }
};

