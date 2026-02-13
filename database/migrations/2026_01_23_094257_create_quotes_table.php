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
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('status', 20)->default('draft'); // draft|completed|abandoned
            $table->string('last_step', 50)->nullable();    // ex: create, calculate, printing...
            $table->decimal('total_ht', 12, 2)->nullable(); // provisoire
            $table->timestamps();
        
            $table->index('status');
        });        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotes');
    }
};
