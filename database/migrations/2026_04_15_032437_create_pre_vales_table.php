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
    Schema::create('pre_vales', function (Blueprint $table) {
        $table->id();
        $table->foreignId('distribuidora_id')->constrained('distribuidoras');
        $table->foreignId('cliente_final_id')->constrained('clientes_finales');
        $table->foreignId('producto_id')->constrained('productos');
        $table->decimal('monto_solicitado', 12, 2);
        $table->enum('estatus', ['pendiente', 'aprobado', 'rechazado', 'expirado', 'cancelado'])
              ->default('pendiente');
        $table->date('fecha_expiracion')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pre_vales');
    }
};
