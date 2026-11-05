<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El técnico pide cambiar, solo en una orden, la cantidad de un insumo; el propietario decide.
        Schema::create('solicitudes_insumo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->decimal('cantidad_prevista', 12, 2)->default(0);
            $table->decimal('cantidad_solicitada', 12, 2);
            $table->string('motivo', 500);
            $table->string('estado', 20)->default('PENDIENTE');
            $table->foreignId('solicitante_id')->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('resuelta_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamp('resuelta_at')->nullable();
            $table->string('nota_resolucion', 500)->nullable();
            $table->timestamps();

            $table->index(['orden_servicio_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_insumo');
    }
};
