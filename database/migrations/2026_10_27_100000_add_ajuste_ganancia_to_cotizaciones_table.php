<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->string('ajuste_tipo', 12)->nullable()->after('observaciones');
            $table->decimal('ajuste_valor', 10, 2)->nullable()->after('ajuste_tipo');
            $table->decimal('ajuste_monto', 10, 2)->default(0)->after('ajuste_valor');
        });
    }

    public function down(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->dropColumn(['ajuste_tipo', 'ajuste_valor', 'ajuste_monto']);
        });
    }
};
