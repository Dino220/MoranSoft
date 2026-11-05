<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Prefijo del código de los productos de la categoría (ej.: REP → REP-001, REP-002…).
        Schema::table('categorias_producto', function (Blueprint $table) {
            $table->string('prefijo', 10)->nullable()->after('nombre');
        });
    }

    public function down(): void
    {
        Schema::table('categorias_producto', function (Blueprint $table) {
            $table->dropColumn('prefijo');
        });
    }
};
