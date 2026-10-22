<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reglas_agente', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->nullable()->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('tipo_equipo_id')->nullable()->constrained('tipos_equipo')->nullOnDelete();
            $table->string('nombre', 150);
            $table->json('sintomas');
            $table->text('causa_probable');
            $table->text('accion_sugerida');
            $table->foreignId('producto_sugerido_id')->nullable()->constrained('productos')->nullOnDelete();
            $table->unsignedTinyInteger('prioridad')->default(5);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['taller_id', 'activo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglas_agente');
    }
};
