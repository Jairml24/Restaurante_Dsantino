<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60)->unique();      // Salón principal, Terraza, Barra...
            $table->unsignedSmallInteger('orden')->default(0); // orden en pantalla
            $table->boolean('activo')->default(true);    // para conservar historial se desactiva, no se borra
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salas');
    }
};
