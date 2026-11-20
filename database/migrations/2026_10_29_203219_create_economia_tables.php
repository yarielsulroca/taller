<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comprobantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->restrictOnDelete();
            $table->string('origen');
            $table->string('tipo');
            $table->boolean('es_fiscal')->default(false);
            $table->string('cuit_emisor', 11);
            $table->string('emisor_razon');
            $table->string('receptor_razon')->nullable();
            $table->unsignedInteger('pto_venta')->nullable();
            $table->unsignedInteger('numero')->nullable();
            $table->string('cae', 14)->nullable();
            $table->date('fecha');
            $table->integer('neto_centavos')->default(0);
            $table->integer('iva_centavos')->default(0);
            $table->integer('no_gravado_centavos')->default(0);
            $table->integer('percepciones_centavos')->default(0);
            $table->integer('total_centavos');
            $table->string('naturaleza')->nullable();
            $table->string('estado');
            $table->string('archivo_path')->nullable();
            $table->string('busqueda');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['cuit_emisor', 'tipo', 'pto_venta', 'numero'], 'comprobantes_unicidad_fiscal');
            $table->index('busqueda');
            $table->index(['taller_id', 'fecha']);
            $table->index('estado');
        });

        Schema::create('comprobante_ivas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comprobante_id')->constrained('comprobantes')->cascadeOnDelete();
            $table->string('alicuota');
            $table->integer('neto_centavos');
            $table->integer('iva_centavos');
            $table->timestamps();
        });

        Schema::create('comprobante_ordenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comprobante_id')->constrained('comprobantes')->cascadeOnDelete();
            $table->foreignId('orden_id')->constrained('ordenes')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['comprobante_id', 'orden_id']);
        });

        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->restrictOnDelete();
            $table->foreignId('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $table->foreignId('orden_id')->nullable()->constrained('ordenes')->nullOnDelete();
            $table->foreignId('comprobante_id')->nullable()->constrained('comprobantes')->nullOnDelete();
            $table->date('fecha');
            $table->string('cond_pago');
            $table->date('fecha_vencimiento')->nullable();
            $table->string('estado_pago');
            $table->integer('neto_centavos')->default(0);
            $table->integer('iva_centavos')->default(0);
            $table->integer('total_centavos');
            $table->integer('pagado_centavos')->default(0);
            $table->string('busqueda');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index('busqueda');
            $table->index(['taller_id', 'estado_pago']);
        });

        Schema::create('compra_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->constrained('compras')->cascadeOnDelete();
            $table->string('descripcion');
            $table->decimal('cantidad', 10, 2);
            $table->integer('precio_unitario_centavos');
            $table->string('alicuota');
            $table->integer('neto_centavos');
            $table->integer('iva_centavos');
            $table->integer('subtotal_centavos');
            $table->foreignId('rubro_id')->nullable()->constrained('rubros')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cuotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->restrictOnDelete();
            $table->string('origen');
            $table->string('referencia_tipo');
            $table->unsignedBigInteger('referencia_id');
            $table->unsignedInteger('numero');
            $table->date('fecha_vencimiento');
            $table->integer('monto_centavos');
            $table->integer('monto_pagado_centavos')->default(0);
            $table->string('estado');
            $table->timestamps();

            $table->index(['referencia_tipo', 'referencia_id']);
            $table->index(['taller_id', 'fecha_vencimiento']);
        });

        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->restrictOnDelete();
            $table->date('fecha');
            $table->string('signo');
            $table->string('naturaleza');
            $table->integer('monto_centavos');
            $table->string('medio');
            $table->string('estado');
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->nullOnDelete();
            $table->foreignId('trabajador_id')->nullable()->constrained('trabajadores')->nullOnDelete();
            $table->foreignId('orden_id')->nullable()->constrained('ordenes')->nullOnDelete();
            $table->foreignId('comprobante_id')->nullable()->constrained('comprobantes')->nullOnDelete();
            $table->foreignId('compra_id')->nullable()->constrained('compras')->nullOnDelete();
            $table->foreignId('rubro_id')->nullable()->constrained('rubros')->nullOnDelete();
            $table->foreignId('tipo_pago_id')->nullable()->constrained('tipos_pago')->nullOnDelete();
            $table->boolean('es_adelanto')->default(false);
            $table->foreignId('descontado_en_id')->nullable()->constrained('movimientos')->nullOnDelete();
            $table->string('observaciones')->nullable();
            $table->string('busqueda');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index('busqueda');
            $table->index(['taller_id', 'fecha', 'estado']);
        });

        Schema::create('imputaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movimiento_id')->constrained('movimientos')->cascadeOnDelete();
            $table->foreignId('cuota_id')->nullable()->constrained('cuotas')->nullOnDelete();
            $table->foreignId('compra_id')->nullable()->constrained('compras')->nullOnDelete();
            $table->foreignId('orden_id')->nullable()->constrained('ordenes')->nullOnDelete();
            $table->integer('monto_centavos');
            $table->timestamps();
        });

        Schema::create('movimiento_adjuntos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movimiento_id')->constrained('movimientos')->cascadeOnDelete();
            $table->string('archivo_path');
            $table->string('nombre_original');
            $table->string('content_type');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimiento_adjuntos');
        Schema::dropIfExists('imputaciones');
        Schema::dropIfExists('movimientos');
        Schema::dropIfExists('cuotas');
        Schema::dropIfExists('compra_items');
        Schema::dropIfExists('compras');
        Schema::dropIfExists('comprobante_ordenes');
        Schema::dropIfExists('comprobante_ivas');
        Schema::dropIfExists('comprobantes');
    }
};
