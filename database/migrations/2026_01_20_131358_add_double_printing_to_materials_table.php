<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::table('materials', function (\Illuminate\Database\Schema\Blueprint $table) {
        $table->boolean('double_printing')->default(false)->after('sheet_price');
    });
}

public function down(): void
{
    Schema::table('materials', function (\Illuminate\Database\Schema\Blueprint $table) {
        $table->dropColumn('double_printing');
    });
}

};
