<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movimientos', function (Blueprint $table) {
            $table->integer('retenciones_centavos')->default(0)->after('monto_centavos');
        });

        Schema::create('movimiento_retenciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movimiento_id')->constrained('movimientos')->cascadeOnDelete();
            $table->string('tipo');
            $table->string('numero');
            $table->integer('monto_centavos');
            $table->timestamps();
        });

        Schema::create('gastos_fijos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->restrictOnDelete();
            $table->string('concepto');
            $table->integer('monto_estimado_centavos');
            $table->string('periodicidad');
            $table->unsignedTinyInteger('dia_vencimiento');
            $table->date('inicio');
            $table->date('fin')->nullable();
            $table->unsignedSmallInteger('dias_aviso')->default(5);
            $table->foreignId('rubro_id')->nullable()->constrained('rubros')->nullOnDelete();
            $table->string('busqueda');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('busqueda');
            $table->index(['taller_id', 'archived_at']);
        });

        Schema::create('vencimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->restrictOnDelete();
            $table->string('origen');
            $table->foreignId('gasto_fijo_id')->nullable()->constrained('gastos_fijos')->nullOnDelete();
            $table->foreignId('trabajador_id')->nullable()->constrained('trabajadores')->nullOnDelete();
            $table->string('concepto');
            $table->integer('monto_centavos');
            $table->date('fecha_vencimiento');
            $table->date('periodo_desde')->nullable();
            $table->date('periodo_hasta')->nullable();
            $table->string('estado');
            $table->string('clave')->unique();
            $table->foreignId('movimiento_id')->nullable()->constrained('movimientos')->nullOnDelete();
            $table->string('motivo_omision')->nullable();
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resuelto_en')->nullable();
            $table->string('busqueda');
            $table->timestamps();

            $table->index('busqueda');
            $table->index(['taller_id', 'estado', 'fecha_vencimiento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vencimientos');
        Schema::dropIfExists('gastos_fijos');
        Schema::dropIfExists('movimiento_retenciones');

        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropColumn('retenciones_centavos');
        });
    }
};
