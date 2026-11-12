<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->cascadeOnDelete();
            $table->string('tipo', 40);
            $table->string('titulo', 120);
            $table->text('mensaje');
            $table->foreignId('orden_servicio_id')->nullable()->constrained('ordenes_servicio')->nullOnDelete();
            $table->unsignedBigInteger('cotizacion_id')->nullable();
            $table->foreignId('enviada_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('clave_unica', 120)->nullable();
            $table->timestamp('leida_at')->nullable();
            $table->timestamp('push_enviado_at')->nullable();
            $table->timestamps();
            $table->index(['cliente_id', 'leida_at']);
            $table->index(['usuario_id', 'leida_at']);
            $table->unique(['taller_id', 'clave_unica']);
        });

        Schema::create('plantillas_notificacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->string('codigo', 60);
            $table->string('nombre', 100);
            $table->string('titulo', 120);
            $table->text('mensaje');
            $table->boolean('automatica')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['taller_id', 'codigo']);
        });

        Schema::create('dispositivos_push', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->cascadeOnDelete();
            $table->string('token', 400)->unique();
            $table->string('plataforma', 20)->nullable();
            $table->timestamp('ultimo_uso_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispositivos_push');
        Schema::dropIfExists('plantillas_notificacion');
        Schema::dropIfExists('notificaciones');
    }
};
