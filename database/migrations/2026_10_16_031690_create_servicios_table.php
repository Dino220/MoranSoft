<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servicios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->string('codigo', 30);
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->decimal('horas_estandar', 6, 2)->default(1);
            $table->decimal('tarifa_hora', 10, 2)->default(0);
            $table->decimal('margen_porcentaje', 5, 2)->default(30);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['taller_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicios');
    }
};
