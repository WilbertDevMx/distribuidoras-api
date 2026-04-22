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
    Schema::create('clientes_finales', function (Blueprint $table) {
        $table->id();
        $table->foreignId('distribuidora_id')->constrained('distribuidoras');
        $table->string('nombre');
        $table->string('curp')->nullable()->unique();
        $table->string('domicilio')->nullable();
        $table->string('banco')->nullable();
        $table->string('cuenta_bancaria')->nullable();
        $table->string('clabe')->nullable();
        $table->enum('estatus', ['activo', 'fallecido', 'inactivo'])->default('activo');
        $table->date('fecha_defuncion')->nullable();
        $table->string('acta_defuncion')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clientes_finales');
    }
};
