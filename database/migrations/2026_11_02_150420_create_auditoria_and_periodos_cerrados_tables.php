<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('roles')->nullable();
            $table->string('accion');
            $table->string('entidad');
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->json('datos_antes')->nullable();
            $table->json('datos_despues')->nullable();
            $table->string('motivo')->nullable();
            $table->string('metodo', 10)->nullable();
            $table->string('ruta')->nullable();
            $table->unsignedSmallInteger('status_http')->nullable();
            $table->unsignedInteger('duracion_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entidad', 'entidad_id']);
            $table->index(['accion', 'created_at']);
            $table->index(['usuario_id', 'created_at']);
        });

        Schema::create('periodos_cerrados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->restrictOnDelete();
            $table->date('desde');
            $table->date('hasta');
            $table->foreignId('cerrado_por')->constrained('users')->restrictOnDelete();
            $table->timestamp('cerrado_en');
            $table->string('motivo')->nullable();
            $table->foreignId('reabierto_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reabierto_en')->nullable();
            $table->timestamps();

            $table->index(['taller_id', 'desde', 'hasta']);
            $table->index(['taller_id', 'reabierto_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periodos_cerrados');
        Schema::dropIfExists('auditoria');
    }
};
