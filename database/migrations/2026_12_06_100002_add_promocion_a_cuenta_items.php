<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cuenta_items', function (Blueprint $table) {
            // Un ítem es un producto O una promoción
            $table->unsignedBigInteger('producto_id')->nullable()->change();

            $table->foreignId('promocion_id')->nullable()
                ->constrained('promociones')->restrictOnDelete();

            // Lo que llevaba la promo al momento de la venta: "1× Pollo 1/4 + 1× Gaseosa"
            $table->string('detalle', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cuenta_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promocion_id');
            $table->dropColumn('detalle');
        });
    }
};