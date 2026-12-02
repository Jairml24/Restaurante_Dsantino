<?php

namespace App\Http\Controllers;

use App\Models\MovimientoCaja;
use App\Models\TurnoCaja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CajaController extends Controller
{
    public function turno(Request $request): Response
    {
        $turno = $this->turnoAbierto($request);

        return Inertia::render('Caja/Turno/Index', [
            'turno' => $turno ? [
                'id' => $turno->id,
                'abierto_at' => $turno->abierto_at->format('d/m/Y H:i'),
            ] : null,
            'resumen' => $turno?->resumen(),
            'movimientos' => $turno
                ? $turno->movimientos()->latest()->get()->map(fn(MovimientoCaja $m) => [
                    'id' => $m->id,
                    'hora' => $m->created_at->format('H:i'),
                    'tipo' => $m->tipo,
                    'concepto' => $m->concepto,
                    'monto' => $m->monto,
                ])
                : [],
        ]);
    }

    public function abrir(Request $request): RedirectResponse
    {
        if ($this->turnoAbierto($request)) {
            return back()->with('error', 'Ya tienes un turno abierto.');
        }

        $datos = $request->validate([
            'monto_apertura' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
        ], [], ['monto_apertura' => 'monto de apertura']);

        TurnoCaja::create([
            'user_id' => $request->user()->id,
            'monto_apertura' => $datos['monto_apertura'],
            'abierto_at' => now(),
        ]);

        return back()->with('success', 'Turno abierto correctamente.');
    }

    public function movimiento(Request $request): RedirectResponse
    {
        $turno = $this->turnoAbierto($request);

        if (!$turno) {
            return back()->with('error', 'Primero abre un turno.');
        }

        $request->merge(['concepto' => trim((string) $request->input('concepto'))]);

        $datos = $request->validate([
            'tipo' => ['required', 'in:ingreso,egreso'],
            'monto' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'concepto' => ['required', 'string', 'max:150'],
        ], [], ['tipo' => 'tipo', 'monto' => 'monto', 'concepto' => 'concepto']);

        MovimientoCaja::create([...$datos, 'turno_id' => $turno->id, 'user_id' => $request->user()->id]);

        return back()->with('success', $datos['tipo'] === 'ingreso' ? 'Ingreso registrado.' : 'Egreso registrado.');
    }

    public function cerrar(Request $request): RedirectResponse
    {
        $turno = $this->turnoAbierto($request);

        if (!$turno) {
            return back()->with('error', 'No tienes un turno abierto.');
        }

        $request->merge(['observacion' => trim((string) $request->input('observacion')) ?: null]);

        $datos = $request->validate([
            'efectivo_contado' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'observacion' => ['nullable', 'string', 'max:255'],
        ], [], ['efectivo_contado' => 'efectivo contado', 'observacion' => 'observación']);

        return DB::transaction(function () use ($turno, $datos) {
            // Se bloquea el turno: mientras se calcula el cierre no se puede anular ni cobrar en él
            $turno = TurnoCaja::lockForUpdate()->findOrFail($turno->id);

            if ($turno->cerrado_at !== null) {
                return back()->with('error', 'Este turno ya está cerrado.');
            }

            $esperado = $turno->resumen()['esperado'];
            $contado = round((float) $datos['efectivo_contado'], 2);
            $diferencia = round($contado - $esperado, 2);

            $turno->update([
                'efectivo_esperado' => $esperado,
                'efectivo_contado' => $contado,
                'diferencia' => $diferencia,
                'observacion' => $datos['observacion'],
                'cerrado_at' => now(),
            ]);

            $mensaje = match (true) {
                $diferencia == 0.0 => 'Turno cerrado. La caja cuadra exacto.',
                $diferencia > 0 => 'Turno cerrado. Sobran S/ ' . number_format($diferencia, 2) . '.',
                default => 'Turno cerrado. Faltan S/ ' . number_format(abs($diferencia), 2) . '.',
            };

            return back()->with('success', $mensaje);
        });
    }

    public function ajustar(Request $request, TurnoCaja $turno): RedirectResponse
    {
        if ($turno->cerrado_at === null) {
            return back()->with('error', 'El turno sigue abierto: el movimiento se registra desde "Turno actual".');
        }

        $request->merge(['concepto' => trim((string) $request->input('concepto'))]);

        $datos = $request->validate([
            'tipo' => ['required', 'in:ingreso,egreso'],
            'monto' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'concepto' => ['required', 'string', 'min:5', 'max:150'],
        ], [], ['tipo' => 'tipo', 'monto' => 'monto', 'concepto' => 'motivo']);

        $diferencia = DB::transaction(function () use ($request, $turno, $datos) {
            $turno = TurnoCaja::lockForUpdate()->findOrFail($turno->id);

            MovimientoCaja::create([
                ...$datos,
                'turno_id' => $turno->id,
                'user_id' => $request->user()->id,
                'posterior_cierre' => true,
            ]);

            $esperado = $turno->resumen()['esperado'];
            $diferencia = round((float) $turno->efectivo_contado - $esperado, 2);

            $turno->update([
                // solo el primer ajuste guarda cómo cerró el cajero
                'diferencia_original' => $turno->diferencia_original ?? $turno->diferencia,
                'efectivo_esperado' => $esperado,
                'diferencia' => $diferencia,
            ]);

            return $diferencia;
        });

        $mensaje = match (true) {
            $diferencia == 0.0 => 'Ajuste registrado. Ahora la caja cuadra exacto.',
            $diferencia > 0 => 'Ajuste registrado. Ahora sobran S/ ' . number_format($diferencia, 2) . '.',
            default => 'Ajuste registrado. Ahora faltan S/ ' . number_format(abs($diferencia), 2) . '.',
        };

        return back()->with('success', $mensaje);
    }

    private function turnoAbierto(Request $request): ?TurnoCaja
    {
        return TurnoCaja::where('user_id', $request->user()->id)
            ->whereNull('cerrado_at')
            ->first();
    }

        public function historial(Request $request): Response
    {
        $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
        ]);

        // Por defecto, solo el día de hoy
        $desde = Carbon::parse($request->input('desde', now()->toDateString()))->startOfDay();
        $hasta = Carbon::parse($request->input('hasta', now()->toDateString()))->endOfDay();

        if ($desde->gt($hasta)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }

        return Inertia::render('Caja/Historial/Index', [
            'turnos' => TurnoCaja::with('user:id,name')
                ->withSum('pagos', 'monto')
                ->whereBetween('abierto_at', [$desde, $hasta])
                ->latest('abierto_at')
                ->limit(500)
                ->get()
                ->map(fn(TurnoCaja $t) => [
                    'id' => $t->id,
                    'cajero' => $t->user->name,
                    'abierto_at' => $t->abierto_at->format('d/m/Y H:i'),
                    'cerrado_at' => $t->cerrado_at?->format('d/m/Y H:i'),
                    'abierto' => $t->cerrado_at === null,
                    'apertura' => $t->monto_apertura,
                    'vendido' => round((float) $t->pagos_sum_monto, 2),
                    'esperado' => $t->efectivo_esperado,
                    'contado' => $t->efectivo_contado,
                    'diferencia' => $t->diferencia,
                ]),
            'filtros' => [
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
            ],
        ]);
    }

    public function detalle(TurnoCaja $turno): Response
    {
        $turno->load('user:id,name');

        return Inertia::render('Caja/Historial/Detalle', [
            'turno' => [
                'id' => $turno->id,
                'cajero' => $turno->user->name,
                'abierto_at' => $turno->abierto_at->format('d/m/Y H:i'),
                'cerrado_at' => $turno->cerrado_at?->format('d/m/Y H:i'),
                'abierto' => $turno->cerrado_at === null,
                'efectivo_contado' => $turno->efectivo_contado,
                'diferencia' => $turno->diferencia,
                'diferencia_original' => $turno->diferencia_original,
                'observacion' => $turno->observacion,
            ],
            'resumen' => $turno->resumen(),
            'movimientos' => $turno->movimientos()->latest()->get()->map(fn(MovimientoCaja $m) => [
                'id' => $m->id,
                'hora' => $m->created_at->format('H:i'),
                'tipo' => $m->tipo,
                'concepto' => $m->concepto,
                'monto' => $m->monto,
                'posterior' => $m->posterior_cierre,
            ]),
            'pagos' => $turno->pagos()->with('medioPago:id,nombre')->latest()->get()->map(fn($p) => [
                'id' => $p->id,
                'hora' => $p->created_at->format('H:i'),
                'medio' => $p->medioPago->nombre,
                'monto' => $p->monto,
                'recibido' => $p->monto_recibido,
                'vuelto' => $p->vuelto,
            ]),
        ]);
    }
}