<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comprobantes', function (Blueprint $table) {
            // null = pendiente de declarar en SUNAT
            $table->timestamp('sunat_enviado_at')->nullable();
            $table->foreignId('sunat_enviado_por')->nullable()
                ->constrained('users')->restrictOnDelete();
            // Serie y correlativo que generó SUNAT (opcional), ej. B001-123 / F001-45
            $table->string('sunat_comprobante', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('comprobantes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sunat_enviado_por');
            $table->dropColumn(['sunat_enviado_at', 'sunat_comprobante']);
        });
    }
};