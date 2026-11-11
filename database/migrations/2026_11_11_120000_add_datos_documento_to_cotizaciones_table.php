<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lo que lleva el documento que recibe el cliente: referencia, condiciones, garantía y forma de pago.
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->string('referencia', 150)->nullable()->after('observaciones');
            $table->text('condiciones')->nullable()->after('referencia');
            $table->unsignedSmallInteger('garantia_dias')->nullable()->after('condiciones');
            $table->string('forma_pago', 100)->nullable()->after('garantia_dias');
        });
    }

    public function down(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->dropColumn(['referencia', 'condiciones', 'garantia_dias', 'forma_pago']);
        });
    }
};
