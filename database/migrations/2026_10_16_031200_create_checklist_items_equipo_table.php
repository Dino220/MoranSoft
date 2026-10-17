<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checklist_items_equipo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->nullable()->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('tipo_equipo_id')->constrained('tipos_equipo')->cascadeOnDelete();
            $table->string('nombre', 100);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['tipo_equipo_id', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_items_equipo');
    }
};
