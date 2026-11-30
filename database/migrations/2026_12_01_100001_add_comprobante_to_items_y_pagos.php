<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Plato cobrado por este comprobante (null = pendiente de pago)
        Schema::table('cuenta_items', function (Blueprint $table) {
            $table->foreignId('comprobante_id')->nullable()
                ->constrained('comprobantes')->restrictOnDelete();
        });

        // Pago que corresponde a este comprobante (null = pagos antiguos)
        Schema::table('pagos', function (Blueprint $table) {
            $table->foreignId('comprobante_id')->nullable()
                ->constrained('comprobantes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('comprobante_id');
        });
        Schema::table('cuenta_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('comprobante_id');
        });
    }
};