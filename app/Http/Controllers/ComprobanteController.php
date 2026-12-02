<?php

namespace App\Http\Controllers;

use App\Models\Comprobante;
use App\Models\Cuenta;
use App\Models\CuentaItem;
use App\Models\Pago;
use App\Models\TurnoCaja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class ComprobanteController extends Controller
{
    private const LIMITE = 1000;

    public function index(Request $request): Response
    {
         $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
        ]);

        // Por defecto, solo el día de hoy
        $desde = Carbon::parse($request->input('desde', now()->toDateString()))->startOfDay();
        $hasta = Carbon::parse($request->input('hasta', now()->toDateString()))->endOfDay();

        // Si vienen al revés, se corrige
        if ($desde->gt($hasta)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }

        // Los recibos de una misma orden (cuenta) quedan juntos; las órdenes más nuevas primero
        $comprobantes = Comprobante::with([
            'cuenta.mesa.sala',
            'cuenta.pagos.medioPago:id,nombre',
            'turno.user:id,name',
            'user:id,name',
            'anuladoPor:id,name',
            'pagos.medioPago:id,nombre',
        ])
            ->whereBetween('created_at', [$desde, $hasta])
            ->orderByDesc('cuenta_id')
            ->orderBy('id')
            ->limit(self::LIMITE)
            ->get();

        // Todos los recibos de cada orden, para saber "2 de 3"
        $hermanos = Comprobante::whereIn('cuenta_id', $comprobantes->pluck('cuenta_id')->unique())
            ->orderBy('id')
            ->get(['id', 'cuenta_id', 'serie', 'numero', 'total', 'estado'])
            ->groupBy('cuenta_id');

        $filas = $comprobantes->map(function (Comprobante $c) use ($hermanos) {
            $cuenta = $c->cuenta;
            $turno = $c->turno;
            $grupo = $hermanos->get($c->cuenta_id, collect());

            // Los recibos anteriores a la división de cuentas no tienen pagos enlazados
            $pagos = $c->pagos->isNotEmpty()
                ? $c->pagos
                : $cuenta->pagos->whereNull('comprobante_id');

            $mesa = $cuenta->mesa
                ? $cuenta->mesa->nombre.($cuenta->mesa->sala ? ' · '.$cuenta->mesa->sala->nombre : '')
                : ($cuenta->tipo === 'delivery' ? 'Delivery' : '—');

            $documento = $c->documento ? ' · '.$c->documento : '';

            return [
                'id' => $c->id,
                'numero' => $c->numero_completo,
                'fecha_hora' => $c->created_at->format('d/m/Y H:i'),
                'mesa' => $mesa,
                'cuenta_id' => $cuenta->id,
                'orden' => $grupo->count() > 1 ? "Orden #{$cuenta->id}" : 'Pago único',
                'orden_pos' => (int) $grupo->search(fn ($h) => $h->id === $c->id) + 1,
                'orden_total' => $grupo->count(),
                'hermanos' => $grupo->map(fn ($h) => [
                    'id' => $h->id,
                    'numero' => $h->numero_completo,
                    'total' => $h->total,
                    'estado' => $h->estado,
                ])->values(),
                'turno_id' => $turno->id,
                'caja' => "Caja N° {$turno->id} · {$turno->user->name}",
                'turno_abierto' => $turno->cerrado_at === null,
                'turno_abierto_at' => $turno->abierto_at->format('d/m/Y H:i'),
                'cobrado_por' => $c->user->name,
                'cobro' => match ($c->modo) {
                    'platos' => 'Por platos',
                    'monto' => 'Por monto',
                    default => 'Toda la cuenta',
                },
                'pidio' => match ($c->tipo_solicitado) {
                    'factura' => 'Factura'.$documento,
                    'boleta' => 'Boleta'.$documento,
                    default => 'Ticket',
                },
                'cliente' => $c->cliente,
                'total' => $c->total,
                'medios' => $pagos->map(fn ($p) => $p->medioPago->nombre)->unique()->implode(', '),
                'pagos' => $pagos->map(fn ($p) => [
                    'id' => $p->id,
                    'medio' => $p->medioPago->nombre,
                    'monto' => $p->monto,
                ])->values(),
                'estado' => $c->estado,
                'motivo_anulacion' => $c->motivo_anulacion,
                'anulado_por' => $c->anuladoPor?->name,
                'anulado_at' => $c->anulado_at?->format('d/m/Y H:i'),
                // Solo se anula mientras la caja en la que se cobró siga abierta
                'puede_anular' => $c->estado === 'emitido' && $turno->cerrado_at === null,
            ];
        });

        return Inertia::render('Caja/Comprobantes/Index', [
            'comprobantes' => $filas,
            'filtros' => [
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
            ],
            'limite_alcanzado' => $comprobantes->count() >= self::LIMITE,
        ]);
    }

    public function anular(Request $request, Comprobante $comprobante): RedirectResponse
    {
        $request->merge(['motivo' => trim((string) $request->input('motivo'))]);

        $datos = $request->validate([
            'motivo' => ['required', 'string', 'min:5', 'max:255'],
        ], [], ['motivo' => 'motivo']);

        return DB::transaction(function () use ($request, $comprobante, $datos) {
            // Mismo orden de bloqueo que al cobrar (primero la cuenta) para evitar bloqueos cruzados
            $cuenta = Cuenta::lockForUpdate()->findOrFail($comprobante->cuenta_id);
            $comprobante = Comprobante::lockForUpdate()->findOrFail($comprobante->id);
            // Se bloquea el turno: no se puede cerrar la caja justo mientras se anula
            $turno = TurnoCaja::lockForUpdate()->findOrFail($comprobante->turno_id);

            if ($comprobante->estado === 'anulado') {
                return back()->with('error', 'Este recibo ya está anulado.');
            }

            if ($comprobante->sunat_enviado_at !== null) {
                return back()->with(
                    'error',
                    'No se puede anular: este recibo ya se declaró en SUNAT. Si fue un error, desmárcalo primero en la vista SUNAT.'
                );
            }
            
            if ($turno->cerrado_at !== null) {
                return back()->with('error', "No se puede anular: la caja N° {$turno->id} ya está cerrada.");
            }

            // Si la cuenta ya estaba pagada vuelve a abrirse: su mesa no puede tener otra cuenta viva
            $reabrir = $cuenta->estado === 'pagada';

            if ($reabrir && $cuenta->mesa_id !== null) {
                $mesaOcupada = Cuenta::where('mesa_id', $cuenta->mesa_id)
                    ->whereIn('estado', Cuenta::ESTADOS_ACTIVOS)
                    ->where('id', '!=', $cuenta->id)
                    ->exists();

                if ($mesaOcupada) {
                    return back()->with(
                        'error',
                        'No se puede anular: la mesa de esta cuenta ya tiene otra cuenta abierta. Cóbrala o ciérrala primero.'
                    );
                }
            }

            // ---------- A partir de aquí solo se escribe ----------
            $numero = $comprobante->numero_completo;

            // Los pagos del recibo dejan de contar en el arqueo de la caja
            $pagosIds = $comprobante->pagosAsociados()->pluck('id');
            Pago::whereIn('id', $pagosIds)->update(['anulado_at' => now()]);

            // Los platos de este recibo vuelven a estar pendientes de cobro
            CuentaItem::where('comprobante_id', $comprobante->id)->update(['comprobante_id' => null]);

            $comprobante->update([
                'estado' => 'anulado',
                'motivo_anulacion' => $datos['motivo'],
                'anulado_por' => $request->user()->id,
                'anulado_at' => now(),
            ]);

            if ($reabrir) {
                $cuenta->update(['estado' => 'por_cobrar', 'pagada_at' => null]);
            }

            $saldo = number_format($cuenta->saldoCentimos() / 100, 2);

            $mensaje = $reabrir
                ? "Recibo {$numero} anulado. La cuenta volvió a estar por cobrar (saldo S/ {$saldo})."
                : "Recibo {$numero} anulado. El saldo de la cuenta es ahora S/ {$saldo}.";

            return back()->with('success', $mensaje);
        });
    }
}