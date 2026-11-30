<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Pago mixto = varias filas para la misma cuenta
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_id')->constrained('cuentas')->restrictOnDelete();
            $table->foreignId('turno_id')->constrained('turnos_caja')->restrictOnDelete();
            $table->foreignId('medio_pago_id')->constrained('medios_pago')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete(); // cajero

            $table->decimal('monto', 10, 2);                      // lo aplicado a la cuenta (el arqueo suma esto)
            $table->decimal('monto_recibido', 10, 2)->nullable(); // solo efectivo: lo que entregó el cliente
            $table->decimal('vuelto', 10, 2)->nullable();         // solo efectivo
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};