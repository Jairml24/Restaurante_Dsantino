<?php

namespace App\Services;

use App\Models\Respaldo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Copia de seguridad de la base de datos con mysqldump.
 *  - La contraseña NO va en la línea de comandos: se pasa en un archivo temporal que se borra al terminar.
 *  - El volcado se comprime al vuelo (.sql.gz) y se escribe primero como .tmp; solo si mysqldump
 *    termina bien y el volcado está completo, se renombra al nombre final.
 *  - Cada intento queda registrado en la tabla `respaldos` (correcto o con error).
 */
class RespaldoService
{
    /**
     * Crea una copia y devuelve el registro (estado 'ok' o 'error').
     * Lanza RuntimeException solo si ya hay otra copia en curso.
     */
    public function crear(string $origen = 'manual', ?int $userId = null): Respaldo
    {
        $cerrojo = Cache::lock('respaldo-en-curso', 900);

        // Retorno temprano: antes de escribir nada
        if (!$cerrojo->get()) {
            throw new RuntimeException('Ya hay una copia en curso. Espera a que termine.');
        }

        try {
            return $this->generar($origen, $userId);
        } finally {
            $cerrojo->release();
        }
    }

    /** Borra del disco los archivos de una copia (carpeta principal y extra). */
    public function borrarArchivos(Respaldo $respaldo): void
    {
        foreach ([$respaldo->ruta(), $respaldo->rutaExtra()] as $ruta) {
            if ($ruta && is_file($ruta)) {
                @unlink($ruta);
            }
        }
    }

    private function generar(string $origen, ?int $userId): Respaldo
    {
        $conexion = config('database.connections.' . config('database.default'));
        $carpeta = rtrim((string) config('respaldos.ruta'), '\\/');
        $nombre = sprintf('respaldo_%s_%s_%s.sql.gz', $conexion['database'] ?? 'bd', now()->format('Ymd_His'), $origen);
        $destino = $carpeta . DIRECTORY_SEPARATOR . $nombre;

        try {
            $this->volcar($conexion, $carpeta, $destino);

            $registro = Respaldo::create([
                'archivo' => $nombre,
                'tamano' => (int) filesize($destino),
                'origen' => $origen,
                'user_id' => $userId,
                'estado' => 'ok',
            ]);
        } catch (Throwable $e) {
            return Respaldo::create([
                'archivo' => null,
                'tamano' => 0,
                'origen' => $origen,
                'user_id' => $userId,
                'estado' => 'error',
                'mensaje' => Str::limit($e->getMessage(), 900),
            ]);
        }

        // La copia ya está hecha: lo que sigue no puede convertirla en error
        $this->copiarAExtra($registro);

        try {
            $this->podar();
        } catch (Throwable $e) {
            report($e);

            $registro->update([
                'mensaje' => trim(($registro->mensaje ? $registro->mensaje . ' ' : '')
                    . 'La copia se creó, pero falló la limpieza de copias antiguas: ' . Str::limit($e->getMessage(), 300)),
            ]);
        }

        return $registro->fresh();
    }

    private function volcar(array $c, string $carpeta, string $destino): void
    {
        if (($c['driver'] ?? '') !== 'mysql') {
            throw new RuntimeException('Las copias de seguridad solo funcionan con MySQL.');
        }

        $this->prepararCarpeta($carpeta);

        $binario = (string) config('respaldos.mysqldump');
        $esRutaCompleta = (bool) preg_match('#^([a-z]:)?[\\\\/]#i', $binario);
        if ($esRutaCompleta && !is_file($binario)) {
            throw new RuntimeException("No se encontró mysqldump en {$binario}. Revisa RESPALDO_MYSQLDUMP en el .env.");
        }

        $cnf = tempnam(sys_get_temp_dir(), 'dsc');
        file_put_contents($cnf, $this->contenidoCnf($c));

        $temporal = $destino . '.tmp';
        $gz = null;

        try {
            $proceso = new Process([
                $binario,
                '--defaults-extra-file=' . $cnf, // siempre va primero
                '--single-transaction',          // copia consistente sin bloquear el sistema
                '--hex-blob',
                '--default-character-set=utf8mb4',
                '--no-tablespaces',
                $c['database'],
            ], null, null, null, (float) config('respaldos.timeout'));

            $gz = gzopen($temporal, 'wb6');
            if ($gz === false) {
                throw new RuntimeException('No se pudo crear el archivo de la copia en la carpeta de destino.');
            }

            $cola = '';
            $proceso->run(function ($tipo, $datos) use ($gz, &$cola, $proceso) {
                if ($tipo === Process::OUT) {
                    gzwrite($gz, $datos);
                    $cola = substr($cola . $datos, -300);
                    $proceso->clearOutput(); // no acumular el volcado en memoria
                }
            });

            gzclose($gz);
            $gz = null;

            if (!$proceso->isSuccessful()) {
                $detalle = trim($proceso->getErrorOutput());
                throw new RuntimeException('mysqldump falló' . ($detalle !== '' ? ': ' . $detalle : '.'));
            }

            // mysqldump termina el volcado con esta línea; si falta, el archivo está incompleto
            if (!str_contains($cola, 'Dump completed')) {
                throw new RuntimeException('La copia quedó incompleta (mysqldump no terminó el volcado).');
            }

            if (!rename($temporal, $destino)) {
                throw new RuntimeException('No se pudo guardar el archivo final de la copia.');
            }
        } finally {
            if (is_resource($gz)) {
                gzclose($gz);
            }
            @unlink($cnf);
            @unlink($temporal);
        }
    }

    private function prepararCarpeta(string $carpeta): void
    {
        if (!is_dir($carpeta) && !@mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
            throw new RuntimeException("No se pudo crear la carpeta de copias: {$carpeta}");
        }

        if (!is_writable($carpeta)) {
            throw new RuntimeException("No se puede escribir en la carpeta de copias: {$carpeta}");
        }
    }

    /** Archivo de opciones de MySQL con los datos de conexión (valores entre comillas y escapados). */
    private function contenidoCnf(array $c): string
    {
        $q = fn($v) => '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $v) . '"';

        return "[client]\n"
            . 'user=' . $q($c['username'] ?? 'root') . "\n"
            . 'password=' . $q($c['password'] ?? '') . "\n"
            . 'host=' . $q($c['host'] ?? '127.0.0.1') . "\n"
            . 'port=' . (int) ($c['port'] ?? 3306) . "\n";
    }

    /** Segunda copia en la carpeta extra. Si falla, la copia principal sigue siendo válida: solo se avisa. */
    private function copiarAExtra(Respaldo $registro): void
    {
        $extra = $registro->rutaExtra();

        if ($extra === null) {
            return;
        }

        try {
            $this->prepararCarpeta(dirname($extra));

            if (!@copy($registro->ruta(), $extra)) {
                throw new RuntimeException('no se pudo copiar el archivo');
            }
        } catch (Throwable $e) {
            $registro->update([
                'mensaje' => 'La copia se creó, pero NO se pudo copiar a la carpeta extra (' . config('respaldos.copia_extra') . '): ' . $e->getMessage(),
            ]);
        }
    }

    /** Conserva solo las últimas N copias correctas y limpia errores viejos. */
    public function podar(): void
    {
        $conservar = max(1, (int) config('respaldos.conservar'));

        // Los N más recientes se quedan; el resto se borra (sin OFFSET, que MySQL no admite sin LIMIT)
        $conservados = Respaldo::where('estado', 'ok')->orderByDesc('id')->limit($conservar)->pluck('id');

        Respaldo::where('estado', 'ok')
            ->whereNotIn('id', $conservados)
            ->get()
            ->each(function (Respaldo $viejo) {
                $this->borrarArchivos($viejo);
                $viejo->delete();
            });

        Respaldo::where('estado', 'error')->where('created_at', '<', now()->subDays(60))->delete();
    }
}