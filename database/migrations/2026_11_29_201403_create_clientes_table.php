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
    Schema::create('clientes', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
        $table->string('nombre');
        $table->string('identificacion', 30)->unique();
        $table->string('telefono', 30);
        $table->string('correo')->nullable()->unique();
        $table->string('direccion')->nullable();
        $table->boolean('activo')->default(true);
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('clientes');
}
};
