<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guias_remision', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->string('numero', 30);
            $table->foreignId('sucursal_origen_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('sucursal_destino_id')->constrained('sucursales')->restrictOnDelete();
            $table->string('estado', 20);
            $table->string('transportista', 120)->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('emitida_por_usuario_id')->constrained('usuarios')->restrictOnDelete();
            $table->dateTime('emitida_at');
            $table->foreignId('recibida_por_usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->dateTime('recibida_at')->nullable();
            $table->text('observaciones_recepcion')->nullable();
            $table->text('motivo_anulacion')->nullable();
            $table->timestamps();

            $table->unique(['taller_id', 'numero']);
            $table->index(['taller_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guias_remision');
    }
};
