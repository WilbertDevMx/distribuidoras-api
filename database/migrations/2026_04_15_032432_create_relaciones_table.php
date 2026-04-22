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
    Schema::create('relaciones', function (Blueprint $table) {
        $table->id();
        $table->foreignId('distribuidora_id')->constrained('distribuidoras');
        $table->foreignId('corte_id')->constrained('cortes');
        $table->decimal('saldo_anterior', 12, 2)->default(0);
        $table->decimal('total_a_pagar', 12, 2);
        $table->decimal('penalizacion', 10, 2)->default(0);
        $table->integer('puntos_generados')->default(0);
        $table->integer('puntos_penalizados')->default(0);
        $table->date('fecha_limite_pago');
        $table->date('fecha_pago_anticipado')->nullable();
        $table->enum('estatus', ['pendiente', 'pagada', 'parcial', 'morosa'])->default('pendiente');
        $table->boolean('autorizada_edicion')->default(false);
        $table->timestamps();
        $table->unique(['distribuidora_id', 'corte_id']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('relaciones');
    }
};
