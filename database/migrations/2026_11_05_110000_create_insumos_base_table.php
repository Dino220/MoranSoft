<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Insumos mínimos que consume cualquier trabajo (estaño, flux, alcohol…): se suman al costo de cada servicio.
        Schema::create('insumos_base', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->decimal('cantidad', 12, 2);
            $table->timestamps();

            $table->unique(['taller_id', 'producto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insumos_base');
    }
};
