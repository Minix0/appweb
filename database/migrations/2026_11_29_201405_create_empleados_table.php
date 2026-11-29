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
    Schema::create('empleados', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
        $table->string('especialidad');
        $table->enum('estado', ['disponible', 'ocupado', 'inactivo'])->default('disponible');
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('empleados');
}
};
