<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cuentas', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 10)->default('salon');       // salon | llevar | delivery
            $table->string('estado', 15)->default('abierta');   // abierta | por_cobrar | pagada | anulada
            $table->foreignId('mesa_id')->nullable()->constrained('mesas')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete(); // quien abrió (mozo)
            $table->unsignedTinyInteger('comensales')->nullable();

            // Dividir y unir (una mesa puede tener varias cuentas a la vez)
            $table->foreignId('dividida_de_id')->nullable()->constrained('cuentas')->restrictOnDelete();
            $table->foreignId('unida_a_id')->nullable()->constrained('cuentas')->restrictOnDelete();

            // Se guardan los totales al cerrar la cuenta; mientras está abierta se calculan de los ítems
            $table->decimal('costo_envio', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);

            $table->timestamp('abierta_at');
            $table->timestamp('pagada_at')->nullable();
            $table->string('motivo_anulacion', 255)->nullable();
            $table->timestamps();

            $table->index(['estado', 'mesa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuentas');
    }
};