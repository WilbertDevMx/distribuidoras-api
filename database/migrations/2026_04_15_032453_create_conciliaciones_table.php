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
    Schema::create('conciliaciones', function (Blueprint $table) {
        $table->id();
        $table->foreignId('cajera_id')->constrained('users');
        $table->string('archivo_banco');
        $table->date('fecha_proceso');
        $table->integer('total_registros')->default(0);
        $table->integer('correctos')->default(0);
        $table->integer('faltantes')->default(0);
        $table->integer('diferencias')->default(0);
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conciliaciones');
    }
};
