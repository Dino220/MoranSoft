<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orden_sesiones_trabajo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->foreignId('tecnico_id')->constrained('usuarios')->restrictOnDelete();
            $table->dateTime('inicio');
            $table->dateTime('fin')->nullable();
            $table->unsignedInteger('minutos')->nullable();
            $table->decimal('costo_hora', 10, 2)->default(0);
            $table->decimal('costo_mano_obra', 10, 2)->nullable();
            $table->string('nota', 255)->nullable();
            $table->timestamps();

            $table->index(['tecnico_id', 'fin']);
            $table->index(['orden_servicio_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orden_sesiones_trabajo');
    }
};
