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
    Schema::create('productos', function (Blueprint $table) {
        $table->id();
        $table->string('nombre');
        $table->text('descripcion')->nullable();
        $table->decimal('monto_prestamo', 12, 2);
        $table->decimal('comision_porcentaje', 5, 2);
        $table->decimal('seguro', 10, 2)->default(0);
        $table->decimal('interes_quincenal', 5, 2);
        $table->integer('quincenas_plazo');
        $table->enum('estatus', ['activo', 'inactivo'])->default('activo');
        $table->foreignId('creado_por')->constrained('users');
        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
