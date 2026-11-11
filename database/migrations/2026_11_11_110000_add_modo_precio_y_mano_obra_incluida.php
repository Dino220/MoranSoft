<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Casos de cotización: cómo se arma el precio de cada falla frecuente.
        Schema::table('reglas_agente', function (Blueprint $table) {
            $table->string('modo_precio', 20)->default('servicio')->after('servicio_codigo');
            $table->decimal('mano_obra_incluida', 10, 2)->nullable()->after('modo_precio');
            $table->decimal('precio_fijo', 10, 2)->nullable()->after('mano_obra_incluida');
            // Cuando un taller personaliza un caso base, su copia reemplaza al original solo para ese taller.
            $table->foreignId('reemplaza_id')->nullable()->after('precio_fijo')->constrained('reglas_agente')->nullOnDelete();
        });

        // Mano de obra que el taller suma al precio del repuesto (por producto o por categoría).
        Schema::table('productos', function (Blueprint $table) {
            $table->decimal('mano_obra_incluida', 10, 2)->nullable()->after('precio_venta');
        });

        Schema::table('categorias_producto', function (Blueprint $table) {
            $table->decimal('mano_obra_incluida', 10, 2)->nullable()->after('prefijo');
        });

        // Cuánto de la línea es mano de obra incluida, para el análisis interno de costos.
        Schema::table('cotizacion_detalles', function (Blueprint $table) {
            $table->decimal('mano_obra_incluida', 10, 2)->default(0)->after('precio_unitario');
        });
    }

    public function down(): void
    {
        Schema::table('cotizacion_detalles', function (Blueprint $table) {
            $table->dropColumn('mano_obra_incluida');
        });

        Schema::table('categorias_producto', function (Blueprint $table) {
            $table->dropColumn('mano_obra_incluida');
        });

        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('mano_obra_incluida');
        });

        Schema::table('reglas_agente', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reemplaza_id');
            $table->dropColumn(['modo_precio', 'mano_obra_incluida', 'precio_fijo']);
        });
    }
};
