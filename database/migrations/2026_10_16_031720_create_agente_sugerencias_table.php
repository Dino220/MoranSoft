<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agente_sugerencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->foreignId('regla_id')->constrained('reglas_agente')->restrictOnDelete();
            $table->decimal('confianza', 5, 2);
            $table->boolean('util')->nullable();
            $table->foreignId('valorada_por_usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->dateTime('valorada_at')->nullable();
            $table->timestamps();

            $table->unique(['orden_servicio_id', 'regla_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agente_sugerencias');
    }
};
