<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abandonos_equipo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->foreignId('orden_servicio_id')->unique()->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->string('estado', 20)->default('EN_BODEGA');
            $table->foreignId('declarado_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->dateTime('fecha_declaracion');
            $table->unsignedInteger('dias_sin_retirar');
            $table->decimal('bodegaje_adeudado', 10, 2)->default(0);
            $table->dateTime('fecha_desarme')->nullable();
            $table->dateTime('fecha_chatarra')->nullable();
            $table->decimal('valor_chatarra', 10, 2)->nullable();
            $table->string('notas', 500)->nullable();
            $table->timestamps();
            $table->index(['taller_id', 'estado']);
        });

        Schema::create('abandono_repuestos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('abandono_id')->constrained('abandonos_equipo')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos');
            $table->decimal('cantidad', 12, 2);
            $table->foreignId('lote_id')->nullable()->constrained('inventario_lotes')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abandono_repuestos');
        Schema::dropIfExists('abandonos_equipo');
    }
};
