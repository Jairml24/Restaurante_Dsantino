<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cuentas', function (Blueprint $table) {
            // Solo delivery: armando | en_cocina | enviado | entregado
            $table->string('delivery_estado', 15)->nullable();
            $table->timestamp('delivery_estado_at')->nullable();
        });

        // Pedidos de delivery que ya existían
        DB::table('cuentas')->where('tipo', 'delivery')->where('estado', 'abierta')
            ->update(['delivery_estado' => 'armando', 'delivery_estado_at' => now()]);
        DB::table('cuentas')->where('tipo', 'delivery')->where('estado', 'por_cobrar')
            ->update(['delivery_estado' => 'en_cocina', 'delivery_estado_at' => now()]);
        DB::table('cuentas')->where('tipo', 'delivery')->where('estado', 'pagada')
            ->update(['delivery_estado' => 'entregado', 'delivery_estado_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('cuentas', function (Blueprint $table) {
            $table->dropColumn(['delivery_estado', 'delivery_estado_at']);
        });
    }
};