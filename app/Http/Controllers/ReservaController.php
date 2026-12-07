<?php

namespace App\Http\Controllers;

use App\Models\Mesa;
use App\Models\Producto;
use App\Models\Reserva;
use App\Models\Sala;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReservaController extends Controller
{
    private const DURACIONES = [60, 90, 120, 150, 180, 240];

    public function index(Request $request): Response
    {
        $hoy = now()->startOfDay();
        $fecha = $this->fechaValida($request->query('fecha')) ?? $hoy->copy();
        $mes = $fecha->copy()->startOfMonth();

        // Cuántas reservas pendientes hay por día del mes
        $resumen = Reserva::where('estado', 'reservada')
            ->whereBetween('inicio_at', [$mes, $mes->copy()->endOfMonth()])
            ->get(['id', 'inicio_at'])
            ->countBy(fn(Reserva $r) => $r->inicio_at->toDateString())
            ->all();

        $reservas = Reserva::with(['mesas.sala', 'platos'])
            ->whereBetween('inicio_at', [$fecha->copy()->startOfDay(), $fecha->copy()->endOfDay()])
            ->orderBy('inicio_at')
            ->get()
            ->map(fn(Reserva $r) => $this->fila($r))
            ->values();

        $salas = Sala::where('activo', true)
            ->orderBy('orden')->orderBy('nombre')
            ->with(['mesas' => fn($q) => $q->where('activo', true)->orderBy('orden')->orderBy('nombre')])
            ->get()
            ->filter(fn(Sala $s) => $s->mesas->isNotEmpty())
            ->map(fn(Sala $s) => [
                'id' => $s->id,
                'nombre' => $s->nombre,
                'mesas' => $s->mesas->map(fn(Mesa $m) => [
                    'id' => $m->id,
                    'nombre' => $m->nombre,
                    'capacidad' => $m->capacidad,
                ])->values(),
            ])
            ->values();

        return Inertia::render('Reservas/Index', [
            'hoy' => $hoy->toDateString(),
            'fecha' => $fecha->toDateString(),
            'mes' => $mes->format('Y-m'),
            'resumen' => $resumen,
            'reservas' => $reservas,
            'salas' => $salas,
            'productos' => Producto::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'precio']),
            'duraciones' => self::DURACIONES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $this->validar($request);

        if ($v['inicio']->isPast()) {
            return back()->withErrors(['hora' => 'Esa hora ya pasó.']);
        }

        return DB::transaction(function () use ($request, $v) {
            // Se revisa el cruce de mesas ANTES de escribir nada
            if ($error = $this->choque($v['mesas'], $v['inicio'], $v['fin'])) {
                return back()->withErrors(['mesas' => $error]);
            }

            $reserva = Reserva::create([
                ...$v['datos'],
                'inicio_at' => $v['inicio'],
                'fin_at' => $v['fin'],
                'estado' => 'reservada',
                'user_id' => $request->user()->id,
            ]);

            $reserva->mesas()->sync($v['mesas']);
            $reserva->platos()->createMany($v['platos']);

            return back()->with('success', 'Reserva registrada correctamente.');
        });
    }

    public function update(Request $request, Reserva $reserva): RedirectResponse
    {
        $v = $this->validar($request);

        return DB::transaction(function () use ($reserva, $v) {
            $reserva = Reserva::lockForUpdate()->findOrFail($reserva->id);

            if ($reserva->estado !== 'reservada') {
                return back()->with('error', 'Solo se puede editar una reserva pendiente.');
            }

            if (!$reserva->inicio_at->equalTo($v['inicio']) && $v['inicio']->isPast()) {
                return back()->withErrors(['hora' => 'Esa hora ya pasó.']);
            }

            if ($error = $this->choque($v['mesas'], $v['inicio'], $v['fin'], $reserva->id)) {
                return back()->withErrors(['mesas' => $error]);
            }

            $reserva->update([
                ...$v['datos'],
                'inicio_at' => $v['inicio'],
                'fin_at' => $v['fin'],
            ]);

            $reserva->mesas()->sync($v['mesas']);
            $reserva->platos()->delete();
            $reserva->platos()->createMany($v['platos']);

            return back()->with('success', 'Reserva actualizada correctamente.');
        });
    }

    public function estado(Request $request, Reserva $reserva): RedirectResponse
    {
        $datos = $request->validate([
            'estado' => ['required', 'in:cumplida,no_asistio,cancelada'],
        ]);

        return DB::transaction(function () use ($reserva, $datos) {
            $reserva = Reserva::lockForUpdate()->findOrFail($reserva->id);

            if ($reserva->estado !== 'reservada') {
                return back()->with('error', 'Esa reserva ya no está pendiente.');
            }

            $reserva->update(['estado' => $datos['estado']]);

            return back()->with('success', match ($datos['estado']) {
                'cumplida' => 'Reserva marcada como atendida.',
                'no_asistio' => 'Reserva marcada como no asistió. Las mesas quedan libres.',
                default => 'Reserva cancelada. Las mesas quedan libres.',
            });
        });
    }

    // ¿Alguna de las mesas ya está reservada en ese rango? Devuelve el mensaje o null.
    private function choque(array $mesaIds, Carbon $inicio, Carbon $fin, ?int $ignorar = null): ?string
    {
        // Se bloquean las mesas: dos reservas simultáneas sobre la misma mesa se procesan una por una
        Mesa::whereIn('id', $mesaIds)->orderBy('id')->lockForUpdate()->get();

        $choques = Reserva::where('estado', 'reservada')
            ->when($ignorar, fn($q) => $q->where('id', '!=', $ignorar))
            ->where('inicio_at', '<', $fin)
            ->where('fin_at', '>', $inicio)
            ->whereHas('mesas', fn($q) => $q->whereIn('mesas.id', $mesaIds))
            ->with(['mesas' => fn($q) => $q->whereIn('mesas.id', $mesaIds)])
            ->get();

        if ($choques->isEmpty()) {
            return null;
        }

        $r = $choques->first();
        $m = $r->mesas->first();

        return "«{$m->nombre}» ya está reservada de {$r->inicio_at->format('H:i')} a {$r->fin_at->format('H:i')} ({$r->cliente}).";
    }

    private function fila(Reserva $r): array
    {
        $ini = $r->inicio_at->hour * 60 + $r->inicio_at->minute;

        return [
            'id' => $r->id,
            'cliente' => $r->cliente,
            'telefono' => $r->telefono,
            'personas' => $r->personas,
            'hora' => $r->inicio_at->format('H:i'),
            'hasta' => $r->fin_at->format('H:i'),
            'ini_min' => $ini,
            'fin_min' => $ini + $r->duracion_minutos,
            'duracion' => $r->duracion_minutos,
            'adelanto' => $r->adelanto,
            'nota' => $r->nota,
            'estado' => $r->estado,
            'mesas' => $r->mesas->map(fn(Mesa $m) => [
                'id' => $m->id,
                'nombre' => $m->nombre,
                'sala' => $m->sala->nombre,
            ])->values(),
            'platos' => $r->platos->map(fn($p) => [
                'producto_id' => $p->producto_id,
                'nombre' => $p->nombre,
                'cantidad' => $p->cantidad,
            ])->values(),
        ];
    }

    private function fechaValida(mixed $valor): ?Carbon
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

    // Devuelve datos de la reserva, mesas, platos y el rango de tiempo
    private function validar(Request $request): array
    {
        $nota = trim((string) $request->input('nota'));
        $adelanto = $request->input('adelanto');

        $request->merge([
            'cliente' => trim((string) $request->input('cliente')),
            'telefono' => preg_replace('/\D+/', '', (string) $request->input('telefono')),
            'nota' => $nota === '' ? null : $nota,
            'adelanto' => ($adelanto === null || $adelanto === '') ? 0 : $adelanto,
            'platos' => $request->input('platos') ?? [],
        ]);

        $v = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d'],
            'hora' => ['required', 'date_format:H:i'],
            'duracion' => ['required', 'integer', Rule::in(self::DURACIONES)],
            'cliente' => ['required', 'string', 'max:150'],
            'telefono' => ['required', 'digits:9'],
            'personas' => ['required', 'integer', 'min:1', 'max:500'],
            'adelanto' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'nota' => ['nullable', 'string', 'max:255'],
            'mesas' => ['required', 'array', 'min:1', 'max:20'],
            'mesas.*' => ['integer', 'distinct', Rule::exists('mesas', 'id')->where('activo', true)],
            'platos' => ['array', 'max:30'],
            'platos.*.producto_id' => ['required', 'integer', 'distinct', Rule::exists('productos', 'id')],
            'platos.*.cantidad' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'mesas.required' => 'Elige al menos una mesa.',
            'mesas.min' => 'Elige al menos una mesa.',
            'platos.*.producto_id.distinct' => 'No repitas el mismo plato: sube su cantidad.',
        ], [
            'hora' => 'hora',
            'duracion' => 'duración',
            'cliente' => 'cliente',
            'telefono' => 'teléfono',
            'personas' => 'personas',
            'adelanto' => 'adelanto',
            'nota' => 'nota',
            'mesas.*' => 'mesa',
            'platos.*.producto_id' => 'plato',
            'platos.*.cantidad' => 'cantidad',
        ]);

        $inicio = Carbon::createFromFormat('Y-m-d H:i', "{$v['fecha']} {$v['hora']}");
        $fin = $inicio->copy()->addMinutes((int) $v['duracion']);

        $nombres = Producto::whereIn('id', collect($v['platos'])->pluck('producto_id'))->pluck('nombre', 'id');

        $platos = collect($v['platos'])->map(fn($p) => [
            'producto_id' => (int) $p['producto_id'],
            'nombre' => $nombres[(int) $p['producto_id']],
            'cantidad' => (int) $p['cantidad'],
        ])->values()->all();

        return [
            'datos' => [
                'cliente' => $v['cliente'],
                'telefono' => $v['telefono'],
                'personas' => (int) $v['personas'],
                'adelanto' => $v['adelanto'],
                'nota' => $v['nota'] ?? null,
                'duracion_minutos' => (int) $v['duracion'],
            ],
            'mesas' => array_map('intval', $v['mesas']),
            'platos' => $platos,
            'inicio' => $inicio,
            'fin' => $fin,
        ];
    }
}