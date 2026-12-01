<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comprobantes', function (Blueprint $table) {
            // Quién y cuándo anuló el recibo (el motivo ya está en motivo_anulacion)
            $table->foreignId('anulado_por')->nullable()
                ->constrained('users')->restrictOnDelete();
            $table->timestamp('anulado_at')->nullable();
        });

        Schema::table('pagos', function (Blueprint $table) {
            // Pago de un recibo anulado: no cuenta en el arqueo de la caja
            $table->timestamp('anulado_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropColumn('anulado_at');
        });

        Schema::table('comprobantes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('anulado_por');
            $table->dropColumn('anulado_at');
        });
    }
};