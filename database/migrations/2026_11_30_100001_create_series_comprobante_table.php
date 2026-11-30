<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series_comprobante', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20)->default('recibo');
            $table->string('serie', 10);
            $table->unsignedInteger('siguiente_numero')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['tipo', 'serie']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('series_comprobante');
    }
};