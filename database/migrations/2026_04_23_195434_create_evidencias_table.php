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
    Schema::create('evidencias', function (Blueprint $table) {
        $table->id();
        $table->morphs('evidenciable'); // presolicitud_id o cualquier modelo
        $table->string('ruta');
        $table->string('nombre_original');
        $table->enum('tipo', ['ine', 'comprobante_domicilio', 'buro_credito', 'vehiculo', 'foto_domicilio', 'otro'])->default('otro');
        $table->foreignId('subido_por')->constrained('users');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evidencias');
    }
};
