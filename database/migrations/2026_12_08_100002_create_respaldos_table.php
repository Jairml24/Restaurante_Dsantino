<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('respaldos', function (Blueprint $table) {
            $table->id();
            $table->string('archivo')->nullable();            // nombre del archivo (null si la copia falló)
            $table->unsignedBigInteger('tamano')->default(0); // bytes
            $table->string('origen', 12);                     // 'manual' | 'programado'
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete(); // null = automática
            $table->string('estado', 8);                      // 'ok' | 'error'
            $table->text('mensaje')->nullable();              // motivo del error o aviso
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('respaldos');
    }
};
