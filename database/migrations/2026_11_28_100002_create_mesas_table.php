<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mesas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sala_id')->constrained('salas')->restrictOnDelete();
            $table->string('nombre', 30);                        // "1", "Mesa 5", "Barra 2"
            $table->unsignedTinyInteger('capacidad')->default(4); // personas
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            // No puede repetirse el nombre dentro de la misma sala
            $table->unique(['sala_id', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mesas');
    }
};
