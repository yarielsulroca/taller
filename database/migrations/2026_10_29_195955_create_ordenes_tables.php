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
        Schema::create('ordenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->restrictOnDelete();
            $table->string('numero', 20);
            $table->foreignId('vehiculo_id')->constrained('vehiculos')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('empresa_id')->nullable()->constrained('empresas')->nullOnDelete();
            $table->foreignId('mecanico_responsable_id')->nullable()->constrained('trabajadores')->nullOnDelete();
            $table->string('estado');
            $table->string('motivo');
            $table->text('diagnostico')->nullable();
            $table->unsignedInteger('km_ingreso');
            $table->date('presupuesto_vigente_hasta')->nullable();
            $table->string('aprobacion_quien')->nullable();
            $table->string('aprobacion_canal')->nullable();
            $table->timestamp('aprobacion_en')->nullable();
            $table->foreignId('validado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validado_en')->nullable();
            $table->text('observaciones')->nullable();
            $table->integer('total_centavos')->default(0);
            $table->string('busqueda');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['taller_id', 'numero']);
            $table->index('estado');
            $table->index('busqueda');
            $table->index(['vehiculo_id', 'estado']);
        });

        Schema::create('ot_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes')->cascadeOnDelete();
            $table->string('tipo');
            $table->string('descripcion');
            $table->decimal('cantidad', 10, 2);
            $table->integer('precio_unitario_centavos')->nullable();
            $table->integer('descuento_centavos')->default(0);
            $table->integer('costo_unitario_centavos')->nullable();
            $table->integer('subtotal_centavos')->default(0);
            $table->string('origen_pieza')->nullable();
            $table->string('estado');
            $table->string('motivo_no_realizado')->nullable();
            $table->foreignId('mecanico_id')->nullable()->constrained('trabajadores')->nullOnDelete();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('ot_participaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes')->cascadeOnDelete();
            $table->foreignId('trabajador_id')->constrained('trabajadores')->restrictOnDelete();
            $table->timestamp('desde')->nullable();
            $table->timestamp('hasta')->nullable();
            $table->decimal('horas', 8, 2)->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('ot_evidencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('ot_items')->nullOnDelete();
            $table->string('momento');
            $table->string('archivo_path');
            $table->string('nombre_original');
            $table->string('content_type');
            $table->string('nota')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ot_transiciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('desde');
            $table->string('hacia');
            $table->string('motivo')->nullable();
            $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ot_transiciones');
        Schema::dropIfExists('ot_evidencias');
        Schema::dropIfExists('ot_participaciones');
        Schema::dropIfExists('ot_items');
        Schema::dropIfExists('ordenes');
    }
};
