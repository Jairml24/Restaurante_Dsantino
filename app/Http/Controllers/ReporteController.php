<?php

namespace App\Http\Controllers;

use App\Models\Comprobante;
use App\Models\TurnoCaja;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReporteController extends Controller
{
    private const MAX_DIAS = 400;
    private const TOP_PLATOS = 20;
    private const TOP_MESAS = 15;
    private const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    private const DIAS_SEMANA = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];

    public function index(Request $request): Response
    {
        $hoy = now()->startOfDay();

        // Por defecto: del 1 del mes hasta hoy
        $desde = $this->fecha($request->query('desde')) ?? $hoy->copy()->startOfMonth();
        $hasta = $this->fecha($request->query('hasta')) ?? $hoy->copy();

        if ($hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        if ($desde->diffInDays($hasta) > self::MAX_DIAS) {
            $desde = $hasta->copy()->subDays(self::MAX_DIAS);
        }

        $agrupar = in_array($request->query('agrupar'), ['dia', 'semana', 'mes'], true)
            ? $request->query('agrupar')
            : 'dia';

        $ini = $desde->copy()->startOfDay();
        $fin = $hasta->copy()->endOfDay();

        // Ventas = comprobantes emitidos (los anulados no cuentan)
        $ventas = fn() => Comprobante::where('estado', 'emitido')->whereBetween('created_at', [$ini, $fin]);

        // ---------- Totales ----------
        $kpi = $ventas()->selectRaw('COALESCE(SUM(total), 0) as total, COUNT(*) as cantidad')->first();
        $totalC = (int) round((float) $kpi->total * 100);
        $cantidad = (int) $kpi->cantidad;

        // ---------- Ventas por día / semana / mes ----------
        $porDia = $ventas()
            ->selectRaw('DATE(created_at) as dia, SUM(total) as total, COUNT(*) as n')
            ->groupBy('dia')
            ->get()
            ->keyBy('dia');

        $buckets = [];

        for ($d = $desde->copy(); $d->lte($hasta); $d->addDay()) {
            $clave = match ($agrupar) {
                'semana' => $d->copy()->startOfWeek()->toDateString(),
                'mes' => $d->format('Y-m'),
                default => $d->toDateString(),
            };

            $buckets[$clave] ??= ['etiqueta' => $this->etiqueta($agrupar, $d), 'centimos' => 0, 'cantidad' => 0];

            if ($fila = $porDia[$d->toDateString()] ?? null) {
                $buckets[$clave]['centimos'] += (int) round((float) $fila->total * 100);
                $buckets[$clave]['cantidad'] += (int) $fila->n;
            }
        }

        $serie = collect($buckets)->map(fn($b) => [
            'etiqueta' => $b['etiqueta'],
            'total' => $b['centimos'] / 100,
            'cantidad' => $b['cantidad'],
        ])->values();

        // ---------- Por medio de pago ----------
        $medios = DB::table('pagos')
            ->join('comprobantes', 'comprobantes.id', '=', 'pagos.comprobante_id')
            ->join('medios_pago', 'medios_pago.id', '=', 'pagos.medio_pago_id')
            ->where('comprobantes.estado', 'emitido')
            ->whereNull('pagos.anulado_at')
            ->whereBetween('comprobantes.created_at', [$ini, $fin])
            ->selectRaw('medios_pago.nombre as medio, SUM(pagos.monto) as total')
            ->groupBy('medios_pago.nombre')
            ->orderByDesc('total')
            ->get()
            ->map(fn($m) => ['medio' => $m->medio, 'total' => (float) $m->total])
            ->values();

        // ---------- Por turno (turnos abiertos en el rango) ----------
        $turnosRango = TurnoCaja::with('user:id,name')
            ->whereBetween('abierto_at', [$ini, $fin])
            ->orderByDesc('abierto_at')
            ->get();

        $totalesTurno = Comprobante::where('estado', 'emitido')
            ->whereIn('turno_id', $turnosRango->pluck('id'))
            ->selectRaw('turno_id, SUM(total) as total, COUNT(*) as n')
            ->groupBy('turno_id')
            ->get()
            ->keyBy('turno_id');

        $turnos = $turnosRango->map(fn(TurnoCaja $t) => [
            'id' => $t->id,
            'cajero' => $t->user->name,
            'abierto_at' => $t->abierto_at->format('d/m H:i'),
            'cerrado_at' => $t->cerrado_at?->format('d/m H:i'),
            'total' => (float) ($totalesTurno[$t->id]->total ?? 0),
            'cantidad' => (int) ($totalesTurno[$t->id]->n ?? 0),
        ])->values();

        // ---------- Platos más vendidos ----------
        $platos = DB::table('cuenta_items')
            ->join('comprobantes', 'comprobantes.id', '=', 'cuenta_items.comprobante_id')
            ->where('comprobantes.estado', 'emitido')
            ->where('cuenta_items.estado', '!=', 'anulado')
            ->whereBetween('comprobantes.created_at', [$ini, $fin])
            ->selectRaw('cuenta_items.nombre as nombre,
                         MAX(cuenta_items.promocion_id IS NOT NULL) as promo,
                         SUM(cuenta_items.cantidad) as unidades,
                         SUM(cuenta_items.cantidad * cuenta_items.precio_unitario) as total')
            ->groupBy('cuenta_items.nombre')
            ->orderByDesc('unidades')
            ->orderByDesc('total')
            ->limit(self::TOP_PLATOS)
            ->get()
            ->map(fn($p) => [
                'nombre' => $p->nombre,
                'promo' => (bool) $p->promo,
                'unidades' => (int) $p->unidades,
                'total' => (float) $p->total,
            ])
            ->values();

        // ---------- Operación: cuentas pagadas en el rango ----------
        $pagadas = fn() => DB::table('cuentas')
            ->where('cuentas.estado', 'pagada')
            ->whereBetween('cuentas.pagada_at', [$ini, $fin]);

        // Mesas más utilizadas (solo salón: el delivery no tiene mesa)
        $mesas = $pagadas()
            ->join('mesas', 'mesas.id', '=', 'cuentas.mesa_id')
            ->join('salas', 'salas.id', '=', 'mesas.sala_id')
            ->selectRaw('mesas.id as id, mesas.nombre as mesa, salas.nombre as sala,
                         COUNT(*) as atendidas,
                         SUM(cuentas.total) as total,
                         AVG(TIMESTAMPDIFF(MINUTE, cuentas.abierta_at, cuentas.pagada_at)) as minutos')
            ->groupBy('mesas.id', 'mesas.nombre', 'salas.nombre')
            ->orderByDesc('atendidas')
            ->orderByDesc('total')
            ->limit(self::TOP_MESAS)
            ->get()
            ->map(fn($m) => [
                'id' => (int) $m->id,
                'mesa' => $m->mesa,
                'sala' => $m->sala,
                'atendidas' => (int) $m->atendidas,
                'total' => (float) $m->total,
                'minutos' => (int) round((float) $m->minutos),
            ])
            ->values();

        // Horas pico: por la hora en que se abrió la cuenta (cuándo llega la gente)
        $porHora = $pagadas()
            ->selectRaw('HOUR(cuentas.abierta_at) as hora, COUNT(*) as n, SUM(cuentas.total) as total')
            ->groupBy('hora')
            ->get()
            ->keyBy('hora');

        $horas = [];

        if ($porHora->isNotEmpty()) {
            $min = (int) $porHora->keys()->min();
            $max = (int) $porHora->keys()->max();

            for ($h = $min; $h <= $max; $h++) {
                $f = $porHora[$h] ?? null;

                $horas[] = [
                    'hora' => $h,
                    'etiqueta' => sprintf('%02d:00', $h),
                    'cuentas' => (int) ($f->n ?? 0),
                    'total' => (float) ($f->total ?? 0),
                ];
            }
        }

        // Días de la semana (lunes = 0)
        $porSemana = $pagadas()
            ->selectRaw('WEEKDAY(cuentas.abierta_at) as d, COUNT(*) as n, SUM(cuentas.total) as total')
            ->groupBy('d')
            ->get()
            ->keyBy('d');

        $dias = collect(range(0, 6))->map(fn(int $d) => [
            'etiqueta' => self::DIAS_SEMANA[$d],
            'cuentas' => (int) ($porSemana[$d]->n ?? 0),
            'total' => (float) ($porSemana[$d]->total ?? 0),
        ])->values();

                // ---------- Canales: salón / delivery / para llevar ----------
        $porTipo = DB::table('comprobantes')
            ->join('cuentas', 'cuentas.id', '=', 'comprobantes.cuenta_id')
            ->where('comprobantes.estado', 'emitido')
            ->whereBetween('comprobantes.created_at', [$ini, $fin])
            ->selectRaw('cuentas.tipo as tipo, SUM(comprobantes.total) as total, COUNT(DISTINCT comprobantes.cuenta_id) as cuentas')
            ->groupBy('cuentas.tipo')
            ->get()
            ->keyBy('tipo');

        $canales = collect(['salon' => 'Salón', 'delivery' => 'Delivery', 'llevar' => 'Para llevar'])
            ->map(function (string $etiqueta, string $tipo) use ($porTipo) {
                $f = $porTipo[$tipo] ?? null;
                $total = (float) ($f->total ?? 0);
                $cuentas = (int) ($f->cuentas ?? 0);

                return [
                    'tipo' => $tipo,
                    'etiqueta' => $etiqueta,
                    'total' => $total,
                    'cuentas' => $cuentas,
                    'promedio' => $cuentas > 0 ? round($total / $cuentas, 2) : 0,
                ];
            })
            ->filter(fn($c) => $c['tipo'] !== 'llevar' || $c['cuentas'] > 0)
            ->values();

        // ---------- Comparativo mensual (no depende de los filtros) ----------
        $nombreMes = fn(Carbon $c) => self::MESES[$c->month - 1] . ' ' . $c->year;
        $finHoy = $hoy->copy()->endOfDay();
        $inicioMeses = $hoy->copy()->startOfMonth()->subMonths(12);

        $porMes = Comprobante::where('estado', 'emitido')
            ->whereBetween('created_at', [$inicioMeses, $finHoy])
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as mes, SUM(total) as total, COUNT(*) as n")
            ->groupBy('mes')
            ->get()
            ->keyBy('mes');

        // 13 meses: el primero solo sirve para calcular la variación del segundo
        $meses = [];
        $anterior = null;

        for ($i = 0; $i <= 12; $i++) {
            $m = $inicioMeses->copy()->addMonths($i);
            $f = $porMes[$m->format('Y-m')] ?? null;
            $totalMes = (float) ($f->total ?? 0);
            $n = (int) ($f->n ?? 0);

            if ($i > 0) {
                $meses[] = [
                    'etiqueta' => $nombreMes($m),
                    'total' => $totalMes,
                    'cantidad' => $n,
                    'promedio' => $n > 0 ? round($totalMes / $n, 2) : 0,
                    'variacion' => $anterior > 0 ? round((($totalMes - $anterior) / $anterior) * 100, 1) : null,
                    'en_curso' => $i === 12,
                ];
            }

            $anterior = $totalMes;
        }

        // Este mes hasta hoy vs el mismo tramo del mes pasado
        $sumar = fn(Carbon $a, Carbon $b) => Comprobante::where('estado', 'emitido')
            ->whereBetween('created_at', [$a, $b])
            ->selectRaw('COALESCE(SUM(total), 0) as total, COUNT(*) as n')
            ->first();

        $iniActual = $hoy->copy()->startOfMonth();
        $iniAnterior = $iniActual->copy()->subMonth();
        $finTramo = $iniAnterior->copy()->addDays(min($hoy->day, $iniAnterior->daysInMonth) - 1)->endOfDay();

        $actual = $sumar($iniActual, $finHoy);
        $tramo = $sumar($iniAnterior, $finTramo);
        $mesPasado = $sumar($iniAnterior, $iniAnterior->copy()->endOfMonth());

        $comparativo = [
            'dia' => $hoy->day,
            'meses' => $meses,
            'actual' => ['etiqueta' => $nombreMes($iniActual), 'total' => (float) $actual->total, 'cantidad' => (int) $actual->n],
            'anterior_tramo' => ['etiqueta' => $nombreMes($iniAnterior), 'total' => (float) $tramo->total, 'cantidad' => (int) $tramo->n],
            'anterior_mes' => ['etiqueta' => $nombreMes($iniAnterior), 'total' => (float) $mesPasado->total, 'cantidad' => (int) $mesPasado->n],
        ];

        return Inertia::render('Reportes/Index', [
            'hoy' => $hoy->toDateString(),
            'filtros' => [
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
                'agrupar' => $agrupar,
            ],
            'kpi' => [
                'total' => $totalC / 100,
                'cantidad' => $cantidad,
                'promedio' => $cantidad > 0 ? intdiv($totalC, $cantidad) / 100 : 0,
            ],
            'serie' => $serie,
            'medios' => $medios,
            'turnos' => $turnos,
            'platos' => $platos,
            'mesas' => $mesas,
            'horas' => $horas,
            'dias' => $dias,
            'canales' => $canales,
            'comparativo' => $comparativo,
        ]);
    }

    private function etiqueta(string $agrupar, Carbon $d): string
    {
        return match ($agrupar) {
            'semana' => 'Sem ' . $d->copy()->startOfWeek()->format('d/m'),
            'mes' => self::MESES[$d->month - 1] . ' ' . $d->year,
            default => $d->format('d/m'),
        };
    }

    private function fecha(mixed $valor): ?Carbon
    {
        if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            return null;
        }

        try {
            $f = Carbon::createFromFormat('!Y-m-d', $valor);
        } catch (\Throwable) {
            return null;
        }

        return $f && $f->format('Y-m-d') === $valor ? $f : null;
    }
}