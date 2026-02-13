<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catégories de produits
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });
        
        // Fournisseurs
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });
        
        // Matériaux
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Ex: "Carton MICRO-SIMPLE Blanc"
            $table->string('type'); // Ex: "Carton", "PVC", "Akilux"
            $table->string('specification')->nullable(); // Ex: "300g", "5mm"
            $table->decimal('price_per_unit', 10, 2)->nullable();
            $table->string('unit')->nullable(); // Ex: "m2", "kg"
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
        
        // Accessoires
        Schema::create('accessories', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Ex: "Twister 75mm"
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
        
        // Types d'impression
        Schema::create('print_types', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Ex: "NUMERIQUE 600dpi Recto seul"
            $table->string('method'); // Ex: "Numérique", "Offset"
            $table->decimal('price_per_m2', 10, 2)->nullable();
            $table->timestamps();
        });
        
        // Finitions
        Schema::create('finishes', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Ex: "Découpe à la forme"
            $table->decimal('price', 10, 2)->nullable();
            $table->timestamps();
        });
        
        // Catalogue produits (templates)
        Schema::create('product_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Ex: "Totem Rectangle"
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description')->nullable();
            $table->decimal('base_price', 10, 2)->nullable();
            $table->json('default_dimensions')->nullable(); // {"width": 600, "height": 1600}
            $table->json('elements')->nullable(); // ["TOTEM", "PIED", "PORTE LEAFLETS"]
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        
        // Éléments de template (TOTEM, PIED, etc.)
        Schema::create('template_elements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_template_id')->constrained()->onDelete('cascade');
            $table->string('name'); // Ex: "TOTEM"
            $table->integer('order')->default(0);
            $table->foreignId('material_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('print_type_id')->nullable()->constrained()->nullOnDelete();
            $table->json('default_dimensions')->nullable();
            $table->timestamps();
        });
        
        // Accessoires par défaut pour un template
        Schema::create('template_accessories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_template_id')->constrained()->onDelete('cascade');
            $table->foreignId('accessory_id')->constrained()->onDelete('cascade');
            $table->integer('quantity')->default(1);
            $table->timestamps();
        });
        
        // Modifier la table products pour lier au catalogue
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('product_template_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->after('product_template_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['product_template_id']);
            $table->dropForeign(['category_id']);
            $table->dropColumn(['product_template_id', 'category_id']);
        });
        
        Schema::dropIfExists('template_accessories');
        Schema::dropIfExists('template_elements');
        Schema::dropIfExists('product_templates');
        Schema::dropIfExists('finishes');
        Schema::dropIfExists('print_types');
        Schema::dropIfExists('accessories');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('categories');
    }
};