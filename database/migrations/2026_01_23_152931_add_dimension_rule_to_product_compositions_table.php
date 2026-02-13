<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_compositions', function (Blueprint $table) {
            // inherit = dimensions = parent
            // shrink_each = parent - shrink_mm sur chaque dimension existante (H/W/D)
            $table->string('dimension_mode', 20)->default('inherit')->after('price_override');
            $table->unsignedInteger('shrink_mm')->nullable()->after('dimension_mode');

            $table->index(['product_template_id', 'component_id']);
        });
    }

    public function down(): void
    {
        Schema::table('product_compositions', function (Blueprint $table) {
            $table->dropIndex(['product_template_id', 'component_id']);
            $table->dropColumn(['dimension_mode', 'shrink_mm']);
        });
    }
};

