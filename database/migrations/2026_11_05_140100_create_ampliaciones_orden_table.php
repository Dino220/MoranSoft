<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Trabajo adicional que el técnico descubre durante la reparación; el propietario lo aprueba y se suma a la orden.
        Schema::create('ampliaciones_orden', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->foreignId('servicio_id')->nullable()->constrained('servicios')->nullOnDelete();
            $table->string('descripcion', 255);
            $table->decimal('precio', 10, 2)->nullable();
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
        Schema::dropIfExists('ampliaciones_orden');
    }
};
