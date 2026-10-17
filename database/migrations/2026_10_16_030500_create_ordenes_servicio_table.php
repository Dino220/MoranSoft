<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordenes_servicio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->string('numero', 30);
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('equipo_id')->constrained('equipos')->restrictOnDelete();
            $table->enum('tipo_servicio', ['reparacion', 'mantenimiento', 'instalacion', 'diagnostico', 'garantia'])
                ->default('reparacion');
            $table->foreignId('orden_origen_id')->nullable()->constrained('ordenes_servicio')->nullOnDelete();
            $table->foreignId('recibido_por_usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('tecnico_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('estado', 30);
            $table->enum('prioridad', ['baja', 'normal', 'urgente'])->default('normal');
            $table->text('falla_reportada');
            $table->text('diagnostico')->nullable();
            $table->text('observaciones_recepcion')->nullable();
            $table->date('fecha_estimada')->nullable();
            $table->dateTime('fecha_entrega')->nullable();
            $table->enum('garantia_tipo', ['sin_garantia', 'dias', 'meses', 'hasta_fecha', 'manual'])
                ->default('sin_garantia');
            $table->unsignedSmallInteger('garantia_valor')->nullable();
            $table->date('garantia_hasta')->nullable();
            $table->text('garantia_condiciones')->nullable();
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('iva', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['taller_id', 'numero']);
            $table->index(['taller_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ordenes_servicio');
    }
};
