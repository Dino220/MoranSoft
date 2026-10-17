<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventario_lotes', function (Blueprint $table) {
            $table->foreignId('compra_detalle_id')->nullable()->after('proveedor_id')
                ->constrained('compra_detalles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inventario_lotes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('compra_detalle_id');
        });
    }
};
