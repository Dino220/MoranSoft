<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orden_asignaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->foreignId('tecnico_id')->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('asignado_por_usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin')->nullable();
            $table->timestamps();

            $table->index(['orden_servicio_id', 'fecha_fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orden_asignaciones');
    }
};
