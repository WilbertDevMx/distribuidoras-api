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
    Schema::create('reclamos', function (Blueprint $table) {
        $table->id();
        $table->foreignId('distribuidora_id')->constrained('distribuidoras');
        $table->foreignId('pago_id')->constrained('pagos');
        $table->text('descripcion');
        $table->string('comprobante');
        $table->enum('estatus', ['abierto', 'en_revision', 'resuelto', 'rechazado'])->default('abierto');
        $table->foreignId('resuelto_por')->nullable()->constrained('users')->nullOnDelete();
        $table->text('resolucion')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reclamos');
    }
};
