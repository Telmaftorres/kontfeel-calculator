<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table des options (définitions globales)
        Schema::create('product_options', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Ex: "Épaisseur", "Couleur"
            $table->string('type'); // Ex: "select", "text", "checkbox", "number"
            $table->text('values')->nullable(); // Ex: "3mm|5mm|10mm" pour select
            $table->string('default_value')->nullable(); // Valeur par défaut
            $table->boolean('is_required')->default(false);
            $table->integer('order')->default(0); // Ordre d'affichage
            $table->timestamps();
        });
        
        // Table de liaison produit <-> options
        Schema::create('product_template_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_template_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_option_id')->constrained()->onDelete('cascade');
            $table->string('default_value')->nullable(); // Surcharge de la valeur par défaut
            $table->decimal('price_modifier', 10, 2)->default(0); // Impact sur le prix
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_template_options');
        Schema::dropIfExists('product_options');
    }
};