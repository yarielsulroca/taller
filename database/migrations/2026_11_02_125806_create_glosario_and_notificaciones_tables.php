<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('glosario', function (Blueprint $table) {
            $table->id();
            $table->string('termino');
            $table->string('clave', 120)->unique();
            $table->string('categoria')->nullable();
            $table->unsignedInteger('usos')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index(['clave', 'activo']);
        });

        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id();
            $table->string('tipo');
            $table->string('titulo');
            $table->text('mensaje');
            $table->string('severidad')->default('aviso');
            $table->string('referencia_tipo')->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->string('rol_destino')->nullable();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('leida')->default(false);
            $table->timestamp('leida_en')->nullable();
            $table->timestamps();

            $table->index(['usuario_id', 'leida']);
            $table->index(['rol_destino', 'leida']);
            $table->index(['tipo', 'referencia_tipo', 'referencia_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
        Schema::dropIfExists('glosario');
    }
};
