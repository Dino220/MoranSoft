<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ordenes_servicio', function (Blueprint $table) {
            $table->string('token_seguimiento', 36)->nullable()->unique()->after('numero');
        });

        // Las órdenes que ya existían reciben su código de seguimiento.
        DB::table('ordenes_servicio')->whereNull('token_seguimiento')->orderBy('id')->each(
            fn (object $orden) => DB::table('ordenes_servicio')
                ->where('id', $orden->id)
                ->update(['token_seguimiento' => (string) Str::uuid()])
        );
    }

    public function down(): void
    {
        Schema::table('ordenes_servicio', function (Blueprint $table) {
            $table->dropUnique(['token_seguimiento']);
            $table->dropColumn('token_seguimiento');
        });
    }
};
