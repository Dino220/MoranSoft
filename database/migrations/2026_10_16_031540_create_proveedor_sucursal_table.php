<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proveedor_sucursal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('proveedor_id')->constrained('proveedores')->cascadeOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->string('condiciones_pago', 100)->nullable();
            $table->unsignedSmallInteger('plazo_entrega_dias')->nullable();
            $table->boolean('es_principal')->default(false);
            $table->timestamps();

            $table->unique(['proveedor_id', 'sucursal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proveedor_sucursal');
    }
};
