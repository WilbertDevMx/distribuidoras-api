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
    Schema::create('creditos', function (Blueprint $table) {
        $table->id();
        $table->foreignId('distribuidora_id')->constrained('distribuidoras');
        $table->foreignId('cliente_final_id')->constrained('clientes_finales');
        $table->foreignId('producto_id')->constrained('productos');
        $table->foreignId('corte_id')->constrained('cortes');
        $table->decimal('monto_prestamo', 12, 2);
        $table->decimal('comision', 12, 2);
        $table->decimal('seguro', 10, 2);
        $table->decimal('interes_total', 12, 2);
        $table->decimal('total', 12, 2);
        $table->decimal('pago_quincenal', 12, 2);
        $table->decimal('saldo_pendiente', 12, 2);
        $table->integer('quincenas_totales');
        $table->integer('quincenas_pagadas')->default(0);
        $table->enum('estatus', ['activo', 'liquidado', 'cancelado'])->default('activo');
        $table->boolean('liquidado_anticipado')->default(false);
        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('creditos');
    }
};
