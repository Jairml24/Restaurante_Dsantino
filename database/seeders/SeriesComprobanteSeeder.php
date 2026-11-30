<?php

namespace Database\Seeders;

use App\Models\SerieComprobante;
use Illuminate\Database\Seeder;

class SeriesComprobanteSeeder extends Seeder
{
    public function run(): void
    {
        SerieComprobante::firstOrCreate(
            ['tipo' => 'recibo', 'serie' => 'R001'],
            ['siguiente_numero' => 1, 'activo' => true]
        );
    }
}