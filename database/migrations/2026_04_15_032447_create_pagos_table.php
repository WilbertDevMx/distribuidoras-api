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
    Schema::create('pagos', function (Blueprint $table) {
        $table->id();
        $table->foreignId('distribuidora_id')->constrained('distribuidoras');
        $table->foreignId('relacion_id')->nullable()->constrained('relaciones')->nullOnDelete();
        $table->foreignId('cajera_id')->nullable()->constrained('users')->nullOnDelete();
        $table->decimal('monto', 12, 2);
        $table->string('referencia')->nullable();
        $table->date('fecha_pago');
        $table->enum('tipo', ['quincenal', 'anticipado', 'liquidacion', 'manual'])->default('quincenal');
        $table->enum('estatus', ['pendiente', 'aplicado', 'en_reclamo'])->default('aplicado');
        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
