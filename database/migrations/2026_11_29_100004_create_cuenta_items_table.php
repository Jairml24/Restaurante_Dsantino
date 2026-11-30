<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cuenta_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_id')->constrained('cuentas')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();

            // Se guardan nombre y precio del momento: cambiar el producto no altera ventas pasadas
            $table->string('nombre', 150);
            $table->decimal('precio_unitario', 10, 2);
            $table->unsignedSmallInteger('cantidad')->default(1);

            $table->string('observacion', 255)->nullable();    // "sin cebolla", "bien cocido"...
            $table->string('estado', 15)->default('pendiente'); // pendiente | enviado | listo | servido | anulado
            $table->timestamp('enviado_at')->nullable();        // cuando salió la comanda a cocina
            $table->timestamps();

            $table->index(['cuenta_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuenta_items');
    }
};