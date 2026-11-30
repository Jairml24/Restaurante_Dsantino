<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comprobantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_id')->constrained('cuentas')->restrictOnDelete();
            $table->foreignId('turno_id')->constrained('turnos_caja')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete(); // quien cobró

            $table->string('tipo', 20)->default('recibo');
            $table->string('serie', 10);
            $table->unsignedInteger('numero');
            $table->decimal('total', 10, 2);
            $table->string('cliente', 150)->nullable();

            $table->string('estado', 10)->default('emitido'); // emitido | anulado
            $table->string('motivo_anulacion', 255)->nullable();
            $table->timestamps();

            $table->unique(['serie', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobantes');
    }
};