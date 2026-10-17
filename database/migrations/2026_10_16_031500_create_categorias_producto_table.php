<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias_producto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->string('nombre', 100);
            $table->timestamps();

            $table->unique(['taller_id', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias_producto');
    }
};
