<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // tipo = 'delivery' y costo_envio ya existen en cuentas
        Schema::table('cuentas', function (Blueprint $table) {
            $table->string('cliente', 150)->nullable();
            $table->string('telefono', 20)->nullable();
            $table->string('direccion', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cuentas', function (Blueprint $table) {
            $table->dropColumn(['cliente', 'telefono', 'direccion']);
        });
    }
};