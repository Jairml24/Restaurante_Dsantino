<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('turnos_caja', function (Blueprint $table) {
            // La diferencia con la que cerró el cajero; se llena en el primer ajuste y no se vuelve a tocar
            $table->decimal('diferencia_original', 10, 2)->nullable()->after('diferencia');
        });

        Schema::table('movimientos_caja', function (Blueprint $table) {
            // true = se registró cuando el turno ya estaba cerrado (ajuste del administrador)
            $table->boolean('posterior_cierre')->default(false)->after('concepto');
        });
    }

    public function down(): void
    {
        Schema::table('turnos_caja', fn(Blueprint $t) => $t->dropColumn('diferencia_original'));
        Schema::table('movimientos_caja', fn(Blueprint $t) => $t->dropColumn('posterior_cierre'));
    }
};