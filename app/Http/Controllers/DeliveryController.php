<?php

namespace App\Http\Controllers;

use App\Models\Cuenta;
use App\Models\Pago;
use App\Models\TurnoCaja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryController extends Controller
{
    // armando -> en_cocina (al cerrar el pedido) -> enviado -> entregado
    private const SIGUIENTE = ['en_cocina' => 'enviado', 'enviado' => 'entregado'];
    private const ANTERIOR = ['enviado' => 'en_cocina', 'entregado' => 'enviado'];
    private const ETIQUETAS = ['en_cocina' => 'en cocina', 'enviado' => 'enviado', 'entregado' => 'entregado'];

    public function index(): Response
    {
        // Un pedido sale de la lista cuando está entregado Y pagado
        $pedidos = Cuenta::where('tipo', 'delivery')
            ->where('estado', '!=', 'anulada')
            ->where(function ($q) {
                $q->where('delivery_estado', '!=', 'entregado')
                    ->orWhereNull('delivery_estado')
                    ->orWhere('estado', '!=', 'pagada');
            })
            ->with([
                'user:id,name',
                'items' => fn($q) => $q->where('estado', '!=', 'anulado'),
                'comprobantes' => fn($q) => $q->where('estado', '!=', 'anulado')->with('turno:id,cerrado_at'),
            ])
            ->orderBy('id')
            ->get()
            ->map(function (Cuenta $c) {
                $subtotalC = (int) $c->items->sum(
                    fn($i) => (int) round((float) $i->precio_unitario * 100) * $i->cantidad
                );
                $envioC = (int) round((float) $c->costo_envio * 100);
                $desde = $c->delivery_estado_at ?? $c->abierta_at;

                // Si ya está cobrado, anularlo implica anular sus recibos: puede estar bloqueado
                $bloqueo = null;
                foreach ($c->comprobantes as $r) {
                    if ($r->turno->cerrado_at !== null) {
                        $bloqueo = "Se cobró en la Caja N° {$r->turno_id}, que ya está cerrada.";
                        break;
                    }
                    if ($r->sunat_enviado_at !== null) {
                        $bloqueo = "El recibo {$r->numero_completo} ya se declaró en SUNAT.";
                        break;
                    }
                }

                return [
                    'id' => $c->id,
                    'estado' => $c->estado, // abierta | por_cobrar | pagada
                    'delivery_estado' => $c->delivery_estado ?? 'armando',
                    'activa' => $c->estaActiva(),
                    'pagado' => $c->estado === 'pagada',
                    'cliente' => $c->cliente,
                    'telefono' => $c->telefono,
                    'direccion' => $c->direccion,
                    'unidades' => (int) $c->items->sum('cantidad'),
                    'sin_enviar' => (int) $c->items->where('estado', 'pendiente')->sum('cantidad'),
                    'envio' => $envioC / 100,
                    'total' => ($subtotalC + $envioC) / 100,
                    'mozo' => $c->user->name,
                    'hora' => $c->abierta_at->format('H:i'),
                    'minutos' => (int) floor($desde->diffInMinutes(now(), true)),
                    'recibos' => $c->comprobantes->map(fn($r) => [
                        'numero' => $r->numero_completo,
                        'total' => (float) $r->total,
                    ])->values(),
                    'cobrado' => (float) $c->comprobantes->sum('total'),
                    'bloqueo_anular' => $bloqueo,
                ];
            })
            ->values();

        return Inertia::render('Delivery/Index', ['pedidos' => $pedidos]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Si ya dejó un pedido vacío sin usar (doble toque), se entra a ese en vez de duplicarlo
        $vacia = Cuenta::where('tipo', 'delivery')
            ->where('estado', 'abierta')
            ->where('user_id', $request->user()->id)
            ->whereDoesntHave('items')
            ->orderBy('id')
            ->first();

        $cuenta = $vacia ?? Cuenta::create([
            'tipo' => 'delivery',
            'estado' => 'abierta',
            'mesa_id' => null,
            'user_id' => $request->user()->id,
            'abierta_at' => now(),
            'delivery_estado' => 'armando',
            'delivery_estado_at' => now(),
        ]);

        return redirect()->route('salon.cuenta', $cuenta);
    }

    // Cierra el pedido: guarda los datos de entrega y el costo de envío, y queda por cobrar.
    // También sirve para editar los datos mientras el pedido sigue por cobrar.
    public function cerrar(Request $request, Cuenta $cuenta): RedirectResponse
    {
        $request->merge([
            'cliente' => trim((string) $request->input('cliente')) ?: null,
            'telefono' => trim((string) $request->input('telefono')),
            'direccion' => trim((string) $request->input('direccion')),
            'costo_envio' => trim((string) $request->input('costo_envio')) ?: '0',
        ]);

        $datos = $request->validate([
            'cliente' => ['nullable', 'string', 'max:150'],
            'telefono' => ['required', 'digits:9'],
            'direccion' => ['required', 'string', 'min:5', 'max:255'],
            'costo_envio' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999.99'],
        ], [
            'telefono.digits' => 'El teléfono debe tener exactamente 9 dígitos.',
        ], [
            'cliente' => 'nombre',
            'telefono' => 'teléfono',
            'direccion' => 'dirección',
            'costo_envio' => 'costo de envío',
        ]);

        return DB::transaction(function () use ($cuenta, $datos) {
            $cuenta = Cuenta::lockForUpdate()->findOrFail($cuenta->id);

            if ($cuenta->tipo !== 'delivery') {
                return back()->with('error', 'Esta cuenta no es un pedido de delivery.');
            }

            if (!$cuenta->estaActiva()) {
                return redirect()->route('delivery.index')->with('error', 'Ese pedido ya no está abierto.');
            }

            if (!$cuenta->items()->where('estado', '!=', 'anulado')->exists()) {
                return back()->with('error', 'El pedido no tiene productos.');
            }

            // Lo que no se envió a cocina sale ahora: al cerrar el pedido ya no admite cambios
            $cuenta->items()
                ->where('estado', 'pendiente')
                ->update(['estado' => 'enviado', 'enviado_at' => now()]);

            // Al cerrar por primera vez pasa a «en cocina»; si solo edita datos, el estado se mantiene
            $primeraVez = !$cuenta->delivery_estado || $cuenta->delivery_estado === 'armando';

            $cuenta->update([
                'cliente' => $datos['cliente'],
                'telefono' => $datos['telefono'],
                'direccion' => $datos['direccion'],
                'costo_envio' => $datos['costo_envio'],
                'estado' => 'por_cobrar',
                'delivery_estado' => $primeraVez ? 'en_cocina' : $cuenta->delivery_estado,
                'delivery_estado_at' => $primeraVez ? now() : $cuenta->delivery_estado_at,
            ]);

            return redirect()->route('salon.cuenta', $cuenta)
                ->with('success', 'Pedido cerrado y enviado a cocina. Listo para cobrar.');
        });
    }

    // Avanza (o retrocede, por si se marcó por error) el estado del pedido
    public function estado(Request $request, Cuenta $cuenta): RedirectResponse
    {
        $datos = $request->validate([
            'sentido' => ['required', 'in:siguiente,anterior'],
        ]);

        return DB::transaction(function () use ($cuenta, $datos) {
            $cuenta = Cuenta::lockForUpdate()->findOrFail($cuenta->id);

            if ($cuenta->tipo !== 'delivery' || $cuenta->estado === 'anulada') {
                return back()->with('error', 'Ese pedido no está disponible.');
            }

            $mapa = $datos['sentido'] === 'siguiente' ? self::SIGUIENTE : self::ANTERIOR;
            $nuevo = $mapa[$cuenta->delivery_estado] ?? null;

            if (!$nuevo) {
                return back()->with('error', 'El pedido no puede cambiar de estado desde aquí.');
            }

            $cuenta->update(['delivery_estado' => $nuevo, 'delivery_estado_at' => now()]);

            return back()->with('success', "Pedido #{$cuenta->id}: " . self::ETIQUETAS[$nuevo] . '.');
        });
    }

    // Anula el pedido (entró por error, no se pudo entregar...). Si ya estaba cobrado,
    // se anulan también sus recibos: solo con la caja abierta y sin declarar en SUNAT.
    public function anular(Request $request, Cuenta $cuenta): RedirectResponse
    {
        $request->merge(['motivo' => trim((string) $request->input('motivo'))]);

        $datos = $request->validate([
            'motivo' => ['required', 'string', 'min:5', 'max:230'],
        ], [], ['motivo' => 'motivo']);

        return DB::transaction(function () use ($request, $cuenta, $datos) {
            $cuenta = Cuenta::lockForUpdate()->findOrFail($cuenta->id);

            if ($cuenta->tipo !== 'delivery') {
                return back()->with('error', 'Esta cuenta no es un pedido de delivery.');
            }

            if ($cuenta->estado === 'anulada') {
                return back()->with('error', 'Este pedido ya está anulado.');
            }

            if ($cuenta->delivery_estado === 'entregado') {
                return back()->with('error', 'El pedido ya fue entregado: no se puede anular.');
            }

            $recibos = $cuenta->comprobantes()
                ->where('estado', '!=', 'anulado')
                ->lockForUpdate()
                ->get();

            // Todas las validaciones van antes de escribir: un return dentro de la transacción confirmaría lo ya escrito
            foreach ($recibos as $recibo) {
                $turno = TurnoCaja::lockForUpdate()->findOrFail($recibo->turno_id);

                if ($turno->cerrado_at !== null) {
                    return back()->with(
                        'error',
                        "No se puede anular: el pedido se cobró en la Caja N° {$turno->id}, que ya está cerrada."
                    );
                }

                if ($recibo->sunat_enviado_at !== null) {
                    return back()->with(
                        'error',
                        "No se puede anular: el recibo {$recibo->numero_completo} ya se declaró en SUNAT."
                    );
                }
            }

            // ---------- A partir de aquí solo se escribe ----------
            if ($recibos->isNotEmpty()) {
                // Sus pagos dejan de contar en el arqueo de la caja
                Pago::whereIn('comprobante_id', $recibos->pluck('id'))->update(['anulado_at' => now()]);

                foreach ($recibos as $recibo) {
                    $recibo->update([
                        'estado' => 'anulado',
                        'motivo_anulacion' => 'Delivery anulado: ' . $datos['motivo'],
                        'anulado_por' => $request->user()->id,
                        'anulado_at' => now(),
                    ]);
                }
            }

            // Los productos quedan anulados (así no aparecen como pendientes en ningún lado)
            $cuenta->items()->where('estado', '!=', 'anulado')->update(['estado' => 'anulado']);

            $cuenta->update([
                'estado' => 'anulada',
                'motivo_anulacion' => $datos['motivo'],
            ]);

            $mensaje = $recibos->isNotEmpty()
                ? "Pedido #{$cuenta->id} anulado. Sus recibos se anularon y el cobro se descontó de la caja: devuelve el dinero al cliente."
                : "Pedido #{$cuenta->id} anulado.";

            return back()->with('success', $mensaje);
        });
    }
}