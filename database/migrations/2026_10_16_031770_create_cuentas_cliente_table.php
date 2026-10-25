<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas_cliente', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->unique()->constrained('clientes')->cascadeOnDelete();
            $table->string('email', 100)->unique();
            $table->string('password');
            $table->boolean('activo')->default(true);
            $table->unsignedTinyInteger('intentos_fallidos')->default(0);
            $table->timestamp('bloqueado_hasta')->nullable();
            $table->timestamp('ultimo_acceso')->nullable();
            $table->timestamps();
        });

        Schema::create('cliente_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_cliente_id')->constrained('cuentas_cliente')->cascadeOnDelete();
            $table->string('nombre', 100);
            $table->string('token_hash', 64)->unique();
            $table->timestamp('ultimo_uso_at')->nullable();
            $table->timestamp('expira_at')->nullable();
            $table->timestamp('revocado_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cliente_tokens');
        Schema::dropIfExists('cuentas_cliente');
    }
};
