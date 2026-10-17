<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventario_lotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->nullOnDelete();
            $table->string('referencia_compra', 60)->nullable();
            $table->decimal('costo_unitario', 10, 4);
            $table->decimal('cantidad_inicial', 12, 2);
            $table->decimal('cantidad_disponible', 12, 2);
            $table->dateTime('fecha_ingreso');
            $table->timestamps();

            $table->index(['sucursal_id', 'producto_id', 'fecha_ingreso']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventario_lotes');
    }
};
