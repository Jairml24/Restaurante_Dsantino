<?php

namespace Database\Seeders;

use App\Models\MedioPago;
use Illuminate\Database\Seeder;

class MediosPagoSeeder extends Seeder
{
    public function run(): void
    {
        // Si ya creaste "Efectivo" a mano, lo reutiliza
        MedioPago::firstOrCreate(['nombre' => MedioPago::EFECTIVO], ['activo' => true]);
    }
}