<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('puntos_venta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taller_id')->constrained('talleres')->cascadeOnDelete();
            $table->unsignedInteger('numero');
            $table->string('alias')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['taller_id', 'numero']);
            $table->index(['taller_id', 'activo']);
        });

        Schema::table('talleres', function (Blueprint $table) {
            $table->boolean('arca_activa')->default(false);
            $table->string('arca_ambiente')->default('homologacion');
            $table->string('arca_cuit', 11)->nullable();
            $table->date('arca_vence_el')->nullable();
            $table->string('arca_crt_path')->nullable();
            $table->string('arca_key_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('talleres', function (Blueprint $table) {
            $table->dropColumn([
                'arca_activa',
                'arca_ambiente',
                'arca_cuit',
                'arca_vence_el',
                'arca_crt_path',
                'arca_key_path',
            ]);
        });

        Schema::dropIfExists('puntos_venta');
    }
};
