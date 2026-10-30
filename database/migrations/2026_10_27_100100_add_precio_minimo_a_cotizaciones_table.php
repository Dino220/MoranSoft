<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->decimal('precio_minimo', 10, 2)->default(0)->after('ajuste_monto');
            $table->boolean('requiere_autorizacion')->default(false)->after('precio_minimo');
            $table->decimal('autorizacion_subtotal', 10, 2)->nullable()->after('requiere_autorizacion');
            $table->foreignId('autorizada_por_usuario_id')->nullable()->after('autorizacion_subtotal')
                ->constrained('usuarios')->nullOnDelete();
            $table->timestamp('autorizada_at')->nullable()->after('autorizada_por_usuario_id');
        });

        Schema::table('cotizacion_detalles', function (Blueprint $table) {
            $table->foreignId('servicio_id')->nullable()->after('cotizacion_id')
                ->constrained('servicios')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cotizacion_detalles', function (Blueprint $table) {
            $table->dropForeign(['servicio_id']);
            $table->dropColumn('servicio_id');
        });

        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->dropForeign(['autorizada_por_usuario_id']);
            $table->dropColumn(['precio_minimo', 'requiere_autorizacion', 'autorizacion_subtotal',
                'autorizada_por_usuario_id', 'autorizada_at']);
        });
    }
};
