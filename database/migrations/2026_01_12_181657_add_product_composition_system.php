<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ajouter le champ "type" aux product_templates
        Schema::table('product_templates', function (Blueprint $table) {
            $table->string('type')->default('simple')->after('name'); // simple ou composed
        });
        
        // Table de composition (quel produit contient quels composants)
        Schema::create('product_compositions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_template_id')->constrained()->onDelete('cascade'); // Le kit
            $table->foreignId('component_id')->constrained('product_templates')->onDelete('cascade'); // Le composant
            $table->integer('quantity')->default(1); // Combien de fois ce composant
            $table->decimal('price_override', 10, 2)->nullable(); // Prix personnalisé (optionnel)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_compositions');
        
        Schema::table('product_templates', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};