<?php

namespace App\Console\Commands;

use App\Services\RespaldoService;
use Illuminate\Console\Command;
use RuntimeException;

class RespaldoCrear extends Command
{
    protected $signature = 'respaldo:crear';

    protected $description = 'Crea una copia de seguridad de la base de datos (archivo .sql.gz)';

    public function handle(RespaldoService $servicio): int
    {
        try {
            $respaldo = $servicio->crear('programado');
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($respaldo->estado !== 'ok') {
            $this->error('No se pudo crear la copia: ' . $respaldo->mensaje);

            return self::FAILURE;
        }

        $this->info('Copia creada: ' . $respaldo->archivo . ' (' . number_format($respaldo->tamano / 1024, 1) . ' KB)');

        if ($respaldo->mensaje) {
            $this->warn($respaldo->mensaje);
        }

        return self::SUCCESS;
    }
}