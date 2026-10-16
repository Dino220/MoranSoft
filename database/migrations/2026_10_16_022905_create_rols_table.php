<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->nullable()->constrained('talleres')->cascadeOnDelete();
            $table->string('nombre', 50);
            $table->string('descripcion', 255)->nullable();
            $table->boolean('es_sistema')->default(false);
            $table->timestamps();

            $table->unique(['taller_id', 'nombre']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
