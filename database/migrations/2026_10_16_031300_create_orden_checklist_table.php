<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orden_checklist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->string('nombre', 100);
            $table->boolean('presente')->default(false);
            $table->string('observacion', 255)->nullable();
            $table->timestamps();

            $table->unique(['orden_servicio_id', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orden_checklist');
    }
};
