<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El logo se guarda como archivo (reducido); en la base solo queda su ruta.
        Schema::table('talleres', function (Blueprint $table) {
            $table->string('logo_ruta', 255)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('talleres', function (Blueprint $table) {
            $table->dropColumn('logo_ruta');
        });
    }
};
