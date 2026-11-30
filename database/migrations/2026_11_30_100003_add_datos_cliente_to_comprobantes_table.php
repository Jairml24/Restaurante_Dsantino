<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comprobantes', function (Blueprint $table) {
            // Lo que pidió el cliente; la boleta o factura real se emite aparte en SUNAT
            $table->string('tipo_solicitado', 10)->default('ticket')->after('cliente'); // ticket | boleta | factura
            $table->string('documento', 11)->nullable()->after('tipo_solicitado');       // DNI (8) o RUC (11)
            $table->string('telefono', 20)->nullable()->after('documento');
        });
    }

    public function down(): void
    {
        Schema::table('comprobantes', function (Blueprint $table) {
            $table->dropColumn(['tipo_solicitado', 'documento', 'telefono']);
        });
    }
};