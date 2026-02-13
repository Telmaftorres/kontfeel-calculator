<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('product_compositions', function (Blueprint $table) {
            $table->string('role', 50)->nullable()->after('price_override');
        });
    }

    public function down(): void
    {
        Schema::table('product_compositions', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};

