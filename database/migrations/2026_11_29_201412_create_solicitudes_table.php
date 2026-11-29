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
    Schema::create('solicitudes', function (Blueprint $table) {
        $table->id();
        $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
        $table->foreignId('servicio_id')->constrained('servicios')->restrictOnDelete();
        $table->foreignId('empleado_id')->nullable()->constrained('empleados')->nullOnDelete();
        $table->text('descripcion');
        $table->date('fecha');
        $table->enum('estado', ['pendiente', 'en_proceso', 'en_espera', 'finalizada'])->default('pendiente');
        $table->enum('prioridad', ['baja', 'media', 'alta'])->default('media');
        $table->timestamps();
        $table->index('estado');
    });
}

public function down(): void
{
    Schema::dropIfExists('solicitudes');
}
};
