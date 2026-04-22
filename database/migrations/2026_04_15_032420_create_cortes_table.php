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
    Schema::create('cortes', function (Blueprint $table) {
        $table->id();
        $table->unsignedTinyInteger('dia_1')->default(14);
        $table->unsignedTinyInteger('dia_2')->default(28);
        $table->date('fecha_vigencia_desde');
        $table->boolean('activo')->default(true);
        $table->foreignId('configurado_por')->constrained('users');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cortes');
    }
};
