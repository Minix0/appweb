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
    Schema::create('historial', function (Blueprint $table) {
        $table->id();
        $table->foreignId('solicitud_id')->constrained('solicitudes')->cascadeOnDelete();
        $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
        $table->string('estado_anterior', 20)->nullable();
        $table->string('estado_nuevo', 20);
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('historial');
}
};
