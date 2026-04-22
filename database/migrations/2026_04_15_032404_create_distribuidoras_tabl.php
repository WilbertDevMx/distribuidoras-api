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
    Schema::create('distribuidoras', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained('users');
        $table->foreignId('sucursal_id')->constrained('sucursales');
        $table->foreignId('coordinador_id')->constrained('users');
        $table->foreignId('presolicitud_id')->nullable()->constrained('presolicitudes')->nullOnDelete();
        $table->enum('categoria', ['cobre', 'plata', 'oro'])->default('cobre');
        $table->decimal('limite_credito', 12, 2)->default(0);
        $table->decimal('credito_disponible', 12, 2)->default(0);
        $table->integer('puntos_acumulados')->default(0);
        $table->enum('estatus', ['activa', 'morosa', 'baja', 'suspendida'])->default('activa');
        $table->string('referencia_pago')->unique()->nullable();
        $table->string('banco')->nullable();
        $table->string('cuenta_bancaria')->nullable();
        $table->string('clabe')->nullable();
        $table->boolean('tiene_tolerancia')->default(false);
        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distribuidoras_tabl');
    }
};
