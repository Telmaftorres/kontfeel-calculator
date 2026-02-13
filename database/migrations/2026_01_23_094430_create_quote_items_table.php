<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
        
            $table->foreignId('product_template_id')->nullable()->constrained('product_templates')->nullOnDelete();
        
            $table->unsignedBigInteger('parent_item_id')->nullable(); // pour kits -> composants
            $table->foreign('parent_item_id')->references('id')->on('quote_items')->nullOnDelete();
        
            $table->string('label')->nullable(); // utile si un jour prestation/humain hors template
            $table->integer('quantity')->default(1);
        
            $table->string('dimension_schema', 10)->default('WH');
            $table->json('dimensions')->nullable(); // mm
            $table->boolean('is_technical_component')->default(false);
        
            $table->decimal('unit_price_ht', 12, 2)->nullable();
            $table->decimal('total_price_ht', 12, 2)->nullable();
        
            $table->timestamps();
        
            $table->index(['quote_id', 'parent_item_id']);
        });        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quote_items');
    }
};
