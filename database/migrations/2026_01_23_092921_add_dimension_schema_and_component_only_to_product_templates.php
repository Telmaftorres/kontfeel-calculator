<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('product_templates', function (Blueprint $table) {
            // enum “light” -> string + contraintes applicatives
            $table->string('dimension_schema', 10)->default('WH')->after('default_dimensions');
            $table->boolean('is_component_only')->default(false)->after('dimension_schema');

            $table->index(['type', 'category_id']);
            $table->index(['category_id', 'is_component_only']);
        });
    }

    public function down(): void
    {
        Schema::table('product_templates', function (Blueprint $table) {
            $table->dropIndex(['type', 'category_id']);
            $table->dropIndex(['category_id', 'is_component_only']);

            $table->dropColumn(['dimension_schema', 'is_component_only']);
        });
    }
};
