<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('modelo_equipo_id')->constrained('modelos_equipo')->restrictOnDelete();
            $table->string('serie', 100)->nullable();
            $table->string('color', 50)->nullable();
            $table->unsignedSmallInteger('pulgadas')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['taller_id', 'serie']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipos');
    }
};
