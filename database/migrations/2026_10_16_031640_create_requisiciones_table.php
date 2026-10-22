<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requisiciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->restrictOnDelete();
            $table->foreignId('solicitante_id')->constrained('usuarios')->restrictOnDelete();
            $table->string('numero', 30);
            $table->string('estado', 20);
            $table->text('observaciones')->nullable();
            $table->text('motivo_rechazo')->nullable();
            $table->foreignId('resuelta_por_usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->dateTime('resuelta_at')->nullable();
            $table->timestamps();

            $table->unique(['taller_id', 'numero']);
            $table->index(['taller_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requisiciones');
    }
};
