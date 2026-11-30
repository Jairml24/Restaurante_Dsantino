<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('turnos_caja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete(); // cajero
            $table->decimal('monto_apertura', 10, 2)->default(0);
            $table->timestamp('abierto_at');
            $table->timestamp('cerrado_at')->nullable();          // null = turno abierto
            $table->decimal('efectivo_esperado', 10, 2)->nullable(); // se calcula y se guarda al cerrar
            $table->decimal('efectivo_contado', 10, 2)->nullable();  // lo que cuenta el cajero
            $table->decimal('diferencia', 10, 2)->nullable();        // contado - esperado
            $table->string('observacion', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'cerrado_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('turnos_caja');
    }
};