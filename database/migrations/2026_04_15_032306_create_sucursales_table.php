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
    Schema::create('sucursales', function (Blueprint $table) {
        $table->id();
        $table->foreignId('parent_id')->nullable()->constrained('sucursales')->nullOnDelete();
        $table->string('nombre');
        $table->boolean('es_matriz')->default(false);
        $table->string('direccion')->nullable();
        $table->string('telefono')->nullable();
        $table->enum('estatus', ['activa', 'inactiva'])->default('activa');
        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sucursales');
    }
};
