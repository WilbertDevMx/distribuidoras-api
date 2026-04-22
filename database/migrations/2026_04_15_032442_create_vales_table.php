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
    Schema::create('vales', function (Blueprint $table) {
        $table->id();
        $table->foreignId('pre_vale_id')->constrained('pre_vales');
        $table->foreignId('cajera_id')->constrained('users');
        $table->foreignId('credito_id')->nullable()->constrained('creditos')->nullOnDelete();
        $table->decimal('monto', 12, 2);
        $table->enum('estatus', ['aprobado', 'rechazado'])->default('aprobado');
        $table->text('motivo_rechazo')->nullable();
        $table->timestamp('fecha_fereo')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vales');
    }
};
