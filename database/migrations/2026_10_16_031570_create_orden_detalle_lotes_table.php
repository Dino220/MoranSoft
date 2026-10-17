<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orden_detalle_lotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('orden_detalle_id')->constrained('orden_detalles')->cascadeOnDelete();
            $table->foreignId('lote_id')->constrained('inventario_lotes')->restrictOnDelete();
            $table->decimal('cantidad', 12, 2);
            $table->decimal('costo_unitario', 10, 4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orden_detalle_lotes');
    }
};
