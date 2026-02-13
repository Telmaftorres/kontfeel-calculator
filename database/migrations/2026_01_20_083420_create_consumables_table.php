<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('consumables', function (Blueprint $table) {
            $table->id();

            $table->string('name'); // Nom commercial
            $table->enum('type', ['packaging', 'consumable'])->default('consumable');
            // packaging = cartons/étuis/emballage
            // consumable = scotch, notice, étiquette, etc.

            $table->string('unit')->default('unit'); // unit, roll, m... (on commence simple)
            $table->decimal('unit_price', 10, 4)->default(0); // prix d'achat unitaire

            $table->string('specification')->nullable(); // dimensions, référence fournisseur, etc.

            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumables');
    }
};

