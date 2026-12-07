<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas', function (Blueprint $table) {
            $table->id();
            $table->string('cliente', 150);
            $table->string('telefono', 20);
            $table->unsignedSmallInteger('personas');
            $table->dateTime('inicio_at');
            $table->dateTime('fin_at');
            $table->unsignedSmallInteger('duracion_minutos');
            $table->decimal('adelanto', 10, 2)->default(0);   // solo anotado, no pasa por caja
            $table->string('nota', 255)->nullable();
            $table->string('estado', 15)->default('reservada'); // reservada | cumplida | no_asistio | cancelada
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['estado', 'inicio_at']);
        });

        Schema::create('reserva_mesas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas')->cascadeOnDelete();
            $table->foreignId('mesa_id')->constrained('mesas')->restrictOnDelete();

            $table->unique(['reserva_id', 'mesa_id']);
        });

        // Platos que pedirán: solo referencia (nombre del momento)
        Schema::create('reserva_platos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->string('nombre', 150);
            $table->unsignedTinyInteger('cantidad')->default(1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reserva_platos');
        Schema::dropIfExists('reserva_mesas');
        Schema::dropIfExists('reservas');
    }
};