<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Sin I, L, O ni U: no se confunden con 0 y 1 al escribirlos. */
    private const ALFABETO = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public function up(): void
    {
        Schema::table('ordenes_servicio', function (Blueprint $table) {
            $table->string('codigo_corto', 10)->nullable()->unique()->after('token_seguimiento');
        });

        // Las órdenes que ya existían reciben su código corto.
        $usados = [];
        DB::table('ordenes_servicio')->whereNull('codigo_corto')->orderBy('id')->each(function (object $orden) use (&$usados) {
            do {
                $codigo = '';
                for ($i = 0; $i < 10; $i++) {
                    $codigo .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
                }
            } while (isset($usados[$codigo]));

            $usados[$codigo] = true;
            DB::table('ordenes_servicio')->where('id', $orden->id)->update(['codigo_corto' => $codigo]);
        });
    }

    public function down(): void
    {
        Schema::table('ordenes_servicio', function (Blueprint $table) {
            $table->dropUnique(['codigo_corto']);
            $table->dropColumn('codigo_corto');
        });
    }
};
