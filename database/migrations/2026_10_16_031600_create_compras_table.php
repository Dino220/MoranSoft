<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
            $table->string('numero', 30);
            $table->string('estado', 20);
            $table->string('referencia_factura', 60)->nullable();
            $table->date('fecha_compra');
            $table->text('observaciones')->nullable();
            $table->text('motivo_anulacion')->nullable();
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('iva', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->dateTime('recibida_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['taller_id', 'numero']);
            $table->index(['taller_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};
