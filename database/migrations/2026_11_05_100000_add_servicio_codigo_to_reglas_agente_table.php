<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Las reglas son globales y los servicios son de cada taller; se enlazan por el código del servicio.
        Schema::table('reglas_agente', function (Blueprint $table) {
            $table->string('servicio_codigo', 30)->nullable()->after('producto_sugerido_id');
        });
    }

    public function down(): void
    {
        Schema::table('reglas_agente', function (Blueprint $table) {
            $table->dropColumn('servicio_codigo');
        });
    }
};
