<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_equipo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->nullable()->constrained('talleres')->cascadeOnDelete();
            $table->string('nombre', 80);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['taller_id', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_equipo');
    }
};
