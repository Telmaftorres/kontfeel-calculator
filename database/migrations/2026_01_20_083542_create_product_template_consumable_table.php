<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_template_consumable', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_template_id')->constrained('product_templates')->cascadeOnDelete();
            $table->foreignId('consumable_id')->constrained('consumables')->cascadeOnDelete();

            $table->integer('default_qty')->default(1); // quantité PAR PLV
            $table->timestamps();

            $table->unique(['product_template_id', 'consumable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_template_consumable');
    }
};

