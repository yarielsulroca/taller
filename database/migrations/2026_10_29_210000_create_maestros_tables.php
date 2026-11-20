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
        Schema::create('talleres', function (Blueprint $table) {
            $table->id();
            $table->string('razon_social');
            $table->string('cuit', 11)->unique();
            $table->string('cond_iva');
            $table->date('cond_iva_desde')->nullable();
            $table->string('domicilio')->nullable();
            $table->date('inicio_actividades')->nullable();
            $table->string('telefono')->nullable();
            $table->string('email')->nullable();
            $table->string('busqueda');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('busqueda');
        });

        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('razon_social');
            $table->string('cuit', 11)->unique();
            $table->string('cond_iva');
            $table->string('tipo_persona');
            $table->string('forma_juridica')->nullable();
            $table->string('telefono')->nullable();
            $table->string('email')->nullable();
            $table->string('direccion')->nullable();
            $table->string('busqueda');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('busqueda');
        });

        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('tipo_doc');
            $table->string('nro_doc');
            $table->string('telefono')->nullable();
            $table->string('email')->nullable();
            $table->string('cond_iva');
            $table->string('tipo_persona');
            $table->string('forma_juridica')->nullable();
            $table->foreignId('empresa_id')->nullable()->constrained('empresas')->nullOnDelete();
            $table->string('busqueda');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('nro_doc');
            $table->index('busqueda');
        });

        Schema::create('vehiculos', function (Blueprint $table) {
            $table->id();
            $table->string('patente', 8)->unique();
            $table->string('marca');
            $table->string('modelo');
            $table->unsignedSmallInteger('anio')->nullable();
            $table->string('vin')->nullable();
            $table->string('motor')->nullable();
            $table->string('color')->nullable();
            $table->unsignedInteger('km_actual')->default(0);
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->string('busqueda');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('busqueda');
        });

        Schema::create('fotos_vehiculo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehiculo_id')->constrained('vehiculos')->cascadeOnDelete();
            $table->string('vista');
            $table->string('archivo_path');
            $table->string('nombre_original');
            $table->string('content_type');
            $table->string('nota')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['vehiculo_id', 'vista']);
        });

        Schema::create('proveedores', function (Blueprint $table) {
            $table->id();
            $table->string('razon_social');
            $table->string('cuit', 11)->unique();
            $table->string('tipo_persona');
            $table->string('forma_juridica')->nullable();
            $table->string('telefono')->nullable();
            $table->string('email')->nullable();
            $table->string('cond_pago');
            $table->string('cond_iva')->nullable();
            $table->string('busqueda');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('busqueda');
        });

        Schema::create('trabajadores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('tipo_remuneracion');
            $table->unsignedInteger('monto_periodo_centavos')->nullable();
            $table->unsignedInteger('valor_hora_centavos')->nullable();
            $table->decimal('porcentaje_comision', 5, 2)->nullable();
            $table->string('periodicidad_pago');
            $table->string('busqueda');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('busqueda');
        });

        Schema::create('rubros', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('tipo');
            $table->string('busqueda');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('busqueda');
        });

        Schema::create('tipos_pago', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->json('schema_extra')->nullable();
            $table->string('busqueda');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('busqueda');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('trabajador_id')
                ->references('id')
                ->on('trabajadores')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['trabajador_id']);
        });

        Schema::dropIfExists('tipos_pago');
        Schema::dropIfExists('rubros');
        Schema::dropIfExists('trabajadores');
        Schema::dropIfExists('proveedores');
        Schema::dropIfExists('fotos_vehiculo');
        Schema::dropIfExists('vehiculos');
        Schema::dropIfExists('clientes');
        Schema::dropIfExists('empresas');
        Schema::dropIfExists('talleres');
    }
};
