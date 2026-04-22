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
    Schema::create('conciliacion_detalles', function (Blueprint $table) {
        $table->id();
        $table->foreignId('conciliacion_id')->constrained('conciliaciones')->cascadeOnDelete();
        $table->foreignId('pago_id')->nullable()->constrained('pagos')->nullOnDelete();
        $table->string('referencia_banco')->nullable();
        $table->decimal('monto_banco', 12, 2)->nullable();
        $table->decimal('monto_sistema', 12, 2)->nullable();
        $table->date('fecha_banco')->nullable();
        $table->enum('resultado', ['correcto', 'faltante', 'diferencia']);
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conciliacion_detalles');
    }
};
