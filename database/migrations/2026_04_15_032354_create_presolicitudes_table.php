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
    Schema::create('presolicitudes', function (Blueprint $table) {
        $table->id();
        $table->foreignId('coordinador_id')->constrained('users');
        $table->foreignId('verificador_id')->nullable()->constrained('users')->nullOnDelete();
        $table->foreignId('sucursal_id')->constrained('sucursales');
        $table->json('datos_personales');
        $table->json('datos_familiares')->nullable();
        $table->json('domicilio');
        $table->json('datos_laborales')->nullable();
        $table->decimal('lat', 10, 7)->nullable();
        $table->decimal('lng', 10, 7)->nullable();
        $table->enum('estatus', ['pendiente', 'asignada', 'verificada', 'rechazada', 'aprobada'])
              ->default('pendiente');
        $table->text('comentarios')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presolicitudes');
    }
};
