<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('costeo_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('servicio_id')->constrained('servicios')->cascadeOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('motivo', 100);
            $table->unsignedTinyInteger('metodo_costo');
            $table->decimal('costo_insumos', 10, 2);
            $table->decimal('merma', 10, 2)->default(0);
            $table->decimal('costo_mano_obra', 10, 2);
            $table->decimal('costo_indirecto', 10, 2)->default(0);
            $table->decimal('costo_total', 10, 2);
            $table->decimal('margen_porcentaje', 6, 2);
            $table->decimal('precio_sugerido', 10, 2);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['servicio_id', 'sucursal_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('costeo_historial');
    }
};
