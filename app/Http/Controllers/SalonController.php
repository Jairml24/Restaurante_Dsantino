<?php

namespace App\Http\Controllers;

use App\Models\Cuenta;
use App\Models\Mesa;
use App\Models\Sala;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Categoria;
use App\Models\CuentaItem;
use App\Models\Producto;
use App\Models\MedioPago;
use App\Models\Pago;
use App\Models\TurnoCaja;
use App\Models\Comprobante;
use App\Models\SerieComprobante;
use App\Models\Promocion;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SalonController extends Controller
{
    public function index(): Response
    {
        // Cuentas vivas agrupadas por mesa: de ahí sale el estado de cada mesa
        $cuentas = Cuenta::whereIn('estado', Cuenta::ESTADOS_ACTIVOS)
            ->whereNotNull('mesa_id')
            ->orderBy('id')
            ->get(['id', 'mesa_id', 'estado', 'abierta_at'])
            ->groupBy('mesa_id');

        $salas = Sala::where('activo', true)
            ->orderBy('orden')->orderBy('nombre')
            ->with(['mesas' => fn($q) => $q->where('activo', true)->orderBy('orden')->orderBy('nombre')])
            ->get()
            ->map(fn(Sala $s) => [
                'id' => $s->id,
                'nombre' => $s->nombre,
                'mesas' => $s->mesas->map(function (Mesa $m) use ($cuentas) {
                    $cs = $cuentas->get($m->id);

                    return [
                        'id' => $m->id,
                        'nombre' => $m->nombre,
                        'capacidad' => $m->capacidad,
                        'estado' => !$cs ? 'libre' : ($cs->contains('estado', 'por_cobrar') ? 'por_cobrar' : 'ocupada'),
                        'cuenta_id' => $cs?->first()?->id,
                        'cuentas' => $cs?->count() ?? 0,
                        'desde' => $cs?->first()?->abierta_at->format('H:i'),
                    ];
                })->values(),
            ])
            ->filter(fn($s) => $s['mesas']->isNotEmpty())
            ->values();

        return Inertia::render('Salon/Index', ['salas' => $salas]);
    }

    public function abrir(Request $request, Mesa $mesa): RedirectResponse
    {
        if (!$mesa->activo || !$mesa->sala->activo) {
            return back()->with('error', 'Esa mesa no está disponible.');
        }

        // Si ya tiene cuenta (por ejemplo, doble toque), se entra a la existente en vez de duplicarla
        $existente = Cuenta::where('mesa_id', $mesa->id)
            ->whereIn('estado', Cuenta::ESTADOS_ACTIVOS)
            ->orderBy('id')
            ->first();

        if ($existente) {
            return redirect()->route('salon.cuenta', $existente);
        }

        $cuenta = Cuenta::create([
            'tipo' => 'salon',
            'estado' => 'abierta',
            'mesa_id' => $mesa->id,
            'user_id' => $request->user()->id,
            'abierta_at' => now(),
        ]);

        return redirect()->route('salon.cuenta', $cuenta);
    }

    public function cuenta(Request $request, Cuenta $cuenta): Response|RedirectResponse
    {
        if (!$cuenta->estaActiva()) {
            return $this->alListado($cuenta, 'Esa cuenta ya no está abierta.');
        }

        $cuenta->load(['mesa.sala', 'user:id,name']);

        // Solo lo pendiente de cobro: lo ya cobrado sale de este listado
        $items = $cuenta->items()
            ->where('estado', '!=', 'anulado')
            ->whereNull('comprobante_id')
            ->orderBy('id')
            ->get()
            ->map(fn(CuentaItem $i) => [
                'id' => $i->id,
                'nombre' => $i->nombre,
                'precio_unitario' => $i->precio_unitario,
                'cantidad' => $i->cantidad,
                'observacion' => $i->observacion,
                'detalle' => $i->detalle,
                'estado' => $i->estado,
                'subtotal' => round((float) $i->precio_unitario * $i->cantidad, 2),
            ]);

        // Platos ya cobrados (bloqueados): solo se muestran en el modal de cobro
        $itemsPagados = $cuenta->items()
            ->where('estado', '!=', 'anulado')
            ->whereNotNull('comprobante_id')
            ->with('comprobante:id,serie,numero')
            ->orderBy('id')
            ->get()
            ->map(fn(CuentaItem $i) => [
                'id' => $i->id,
                'nombre' => $i->nombre,
                'cantidad' => $i->cantidad,
                'subtotal' => round((float) $i->precio_unitario * $i->cantidad, 2),
                'comprobante' => $i->comprobante?->numero_completo,
            ]);

        $pagadoC = $cuenta->cobradoCentimos();
        $saldoC = $this->centimos($cuenta->calcularTotal()) - $pagadoC;

        $carta = Categoria::where('activo', true)
            ->orderBy('orden')->orderBy('nombre')
            ->with(['productos' => fn($q) => $q->where('activo', true)->orderBy('nombre')])
            ->get()
            ->filter(fn($c) => $c->productos->isNotEmpty())
            ->map(fn($c) => [
                'id' => $c->id,
                'nombre' => $c->nombre,
                'productos' => $c->productos->map(fn($p) => [
                    'id' => $p->id,
                    'nombre' => $p->nombre,
                    'descripcion' => $p->descripcion,
                    'precio' => $p->precio,
                    'disponible' => $p->disponible,
                ])->values(),
            ])
            ->values();

        // Las promociones activas salen como una categoría más, al final de la carta
        $promos = Promocion::where('activo', true)
            ->with('items.producto')
            ->orderBy('nombre')
            ->get()
            ->map(fn(Promocion $p) => [
                'id' => $p->id,
                'promocion' => true,
                'nombre' => $p->nombre,
                'descripcion' => $p->items->map(fn($i) => "{$i->cantidad}× {$i->producto->nombre}")->implode(' + '),
                'precio' => $p->precio,
                // Si algún producto de la promo está agotado o desactivado, la promo no se puede vender
                'disponible' => $p->items->every(fn($i) => $i->producto->activo && $i->producto->disponible),
            ])
            ->values();

        if ($promos->isNotEmpty()) {
            $carta->push(['id' => 'promos', 'nombre' => 'Promociones', 'productos' => $promos]);
        }

        // Efectivo primero; el medio "Efectivo" es el único que admite vuelto
        $medios = MedioPago::where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->sortByDesc('es_efectivo')
            ->values();

        $turnoAbierto = TurnoCaja::where('user_id', $request->user()->id)
            ->whereNull('cerrado_at')
            ->exists();

        return Inertia::render('Salon/Cuenta', [
            'cuenta' => [
                'id' => $cuenta->id,
                'estado' => $cuenta->estado,
                'mesa' => $cuenta->mesa?->nombre,
                'sala' => $cuenta->mesa?->sala?->nombre,
                'mozo' => $cuenta->user->name,
                'abierta_at' => $cuenta->abierta_at->format('d/m/Y H:i'),
                'pagado' => $pagadoC / 100,
                'tipo' => $cuenta->tipo,
                'delivery' => $cuenta->tipo === 'delivery' ? [
                    'cliente' => $cuenta->cliente,
                    'telefono' => $cuenta->telefono,
                    'direccion' => $cuenta->direccion,
                    'costo_envio' => (float) $cuenta->costo_envio,
                ] : null,
            ],
            'items' => $items,
            'itemsPagados' => $itemsPagados,
            'total' => $saldoC / 100, // saldo pendiente
            'carta' => $carta,
            'medios' => $medios,
            'turnoAbierto' => $turnoAbierto,
        ]);
    }

    public function agregarItem(Request $request, Cuenta $cuenta): RedirectResponse
    {
        if ($error = $this->noEditable($cuenta)) {
            return $error;
        }

        $datos = $request->validate([
            'producto_id' => ['nullable', 'required_without:promocion_id', Rule::exists('productos', 'id')->where('activo', true)],
            'promocion_id' => ['nullable', 'required_without:producto_id', Rule::exists('promociones', 'id')->where('activo', true)],
            'cantidad' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $cantidad = (int) ($datos['cantidad'] ?? 1);

        if (!empty($datos['promocion_id'])) {
            return $this->agregarPromocion($cuenta, (int) $datos['promocion_id'], $cantidad);
        }

        $producto = Producto::findOrFail($datos['producto_id']);

        if (!$producto->disponible) {
            return back()->with('error', "«{$producto->nombre}» está agotado.");
        }

        return DB::transaction(function () use ($cuenta, $producto, $cantidad) {
            // Se bloquea la cuenta: peticiones simultáneas se procesan una por una
            Cuenta::whereKey($cuenta->id)->lockForUpdate()->first();

            // Si ya hay una línea sin enviar del mismo producto, sin nota y sin cobrar, se suma a esa
            $item = $cuenta->items()
                ->where('producto_id', $producto->id)
                ->where('estado', 'pendiente')
                ->whereNull('observacion')
                ->whereNull('comprobante_id')
                ->lockForUpdate()
                ->first();

            if ($item) {
                if ($item->cantidad + $cantidad > 99) {
                    $item->update(['cantidad' => 99]);

                    return back()->with('error', 'La cantidad máxima por producto es 99.');
                }

                $item->update(['cantidad' => $item->cantidad + $cantidad]);
            } else {
                $cuenta->items()->create([
                    'producto_id' => $producto->id,
                    'nombre' => $producto->nombre,           // nombre y precio del momento
                    'precio_unitario' => $producto->precio,
                    'cantidad' => $cantidad,
                    'estado' => 'pendiente',
                ]);
            }

            return back();
        });
    }

    // Una promoción entra al pedido como un solo ítem, con su precio y lo que lleva
    private function agregarPromocion(Cuenta $cuenta, int $promocionId, int $cantidad): RedirectResponse
    {
        $promo = Promocion::with('items.producto')->findOrFail($promocionId);

        foreach ($promo->items as $linea) {
            if (!$linea->producto->activo || !$linea->producto->disponible) {
                return back()->with(
                    'error',
                    "«{$promo->nombre}» no está disponible: «{$linea->producto->nombre}» está agotado."
                );
            }
        }

        $detalle = Str::limit(
            $promo->items->map(fn($l) => "{$l->cantidad}× {$l->producto->nombre}")->implode(' + '),
            500,
            ''
        );

        return DB::transaction(function () use ($cuenta, $promo, $cantidad, $detalle) {
            Cuenta::whereKey($cuenta->id)->lockForUpdate()->first();

            $item = $cuenta->items()
                ->where('promocion_id', $promo->id)
                ->where('estado', 'pendiente')
                ->whereNull('observacion')
                ->whereNull('comprobante_id')
                ->lockForUpdate()
                ->first();

            if ($item) {
                if ($item->cantidad + $cantidad > 99) {
                    $item->update(['cantidad' => 99]);

                    return back()->with('error', 'La cantidad máxima por producto es 99.');
                }

                $item->update(['cantidad' => $item->cantidad + $cantidad]);
            } else {
                $cuenta->items()->create([
                    'producto_id' => null,
                    'promocion_id' => $promo->id,
                    'nombre' => $promo->nombre,              // nombre, precio y contenido del momento
                    'precio_unitario' => $promo->precio,
                    'detalle' => $detalle,
                    'cantidad' => $cantidad,
                    'estado' => 'pendiente',
                ]);
            }

            return back();
        });
    }

    public function actualizarItem(Request $request, Cuenta $cuenta, CuentaItem $item): RedirectResponse
    {
        if ($error = $this->noEditable($cuenta)) {
            return $error;
        }

        abort_unless($item->cuenta_id === $cuenta->id, 404);

        if ($item->comprobante_id !== null) {
            return back()->with('error', 'Ese producto ya fue cobrado y no se puede modificar.');
        }

        if ($item->estado !== 'pendiente') {
            return back()->with('error', 'Ese producto ya se envió a cocina y no se puede modificar.');
        }

        if ($request->has('observacion')) {
            $request->merge(['observacion' => trim((string) $request->input('observacion')) ?: null]);
        }

        $datos = $request->validate([
            'cantidad' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'observacion' => ['sometimes', 'nullable', 'string', 'max:255'],
        ], [], ['cantidad' => 'cantidad', 'observacion' => 'nota']);

        $item->update($datos);

        return back();
    }

    public function eliminarItem(Cuenta $cuenta, CuentaItem $item): RedirectResponse
    {
        if ($error = $this->noEditable($cuenta)) {
            return $error;
        }

        abort_unless($item->cuenta_id === $cuenta->id, 404);

        if ($item->comprobante_id !== null) {
            return back()->with('error', 'Ese producto ya fue cobrado y no se puede quitar.');
        }

        if ($item->estado !== 'pendiente') {
            return back()->with('error', 'Ese producto ya se envió a cocina: no se puede quitar desde aquí.');
        }

        $item->delete();

        return back();
    }

    public function enviarCocina(Cuenta $cuenta): RedirectResponse
    {
        if ($error = $this->noEditable($cuenta)) {
            return $error;
        }

        $enviados = $cuenta->items()
            ->where('estado', 'pendiente')
            ->update(['estado' => 'enviado', 'enviado_at' => now()]);

        if ($enviados === 0) {
            return back()->with('error', 'No hay productos nuevos por enviar.');
        }

        return back()->with('success', 'Pedido enviado a cocina.');
    }

    // Solo se arma el pedido mientras la cuenta está abierta
    private function noEditable(Cuenta $cuenta): ?RedirectResponse
    {
        if (!$cuenta->estaActiva()) {
            return $this->alListado($cuenta, 'Esa cuenta ya no está abierta.');
        }

        if ($cuenta->estado !== 'abierta') {
            return back()->with('error', 'La cuenta está por cobrar y ya no admite cambios.');
        }

        return null;
    }

    public function anular(Cuenta $cuenta): RedirectResponse
    {
        if (!$cuenta->estaActiva()) {
            return $this->alListado($cuenta, 'Esa cuenta ya no está abierta.');
        }

        if ($cuenta->items()->exists()) {
            return back()->with('error', 'No se puede anular: la cuenta ya tiene productos.');
        }

        $cuenta->update([
            'estado' => 'anulada',
            'motivo_anulacion' => 'Abierta por error (sin productos)',
        ]);

        if ($cuenta->tipo === 'delivery') {
            return redirect()->route('delivery.index')->with('success', 'Pedido de delivery anulado.');
        }

        return redirect()->route('salon.index')->with('success', 'Cuenta anulada. La mesa quedó libre.');
    }

    public function pedirCuenta(Cuenta $cuenta): RedirectResponse
    {
        if ($cuenta->tipo === 'delivery') {
            return back()->with('error', 'En delivery usa «Cerrar pedido» para pedir los datos de entrega.');
        }

        if ($cuenta->estado !== 'abierta') {
            return back()->with('error', 'La cuenta ya no está abierta para pedir la cuenta.');
        }

        if (!$cuenta->items()->where('estado', '!=', 'anulado')->exists()) {
            return back()->with('error', 'La cuenta no tiene productos.');
        }

        $cuenta->update(['estado' => 'por_cobrar']);

        return back()->with('success', 'Cuenta lista para cobrar.');
    }

    public function reabrir(Cuenta $cuenta): RedirectResponse
    {
        if ($cuenta->tipo === 'delivery' && in_array($cuenta->delivery_estado, ['enviado', 'entregado'], true)) {
            return back()->with('error', 'El pedido ya salió: no se puede volver a abrir.');
        }

        if ($cuenta->estado !== 'por_cobrar') {
            return back()->with('error', 'Solo se puede reabrir una cuenta por cobrar.');
        }

        $cuenta->update(['estado' => 'abierta']);

        return back()->with('success', 'Pedido reabierto.');
    }

    public function cobrar(Request $request, Cuenta $cuenta): RedirectResponse
    {
        $turno = TurnoCaja::where('user_id', $request->user()->id)->whereNull('cerrado_at')->first();

        if (!$turno) {
            return back()->with('error', 'Abre tu turno de caja para poder cobrar.');
        }

        $tipoSolicitado = $request->input('tipo_solicitado', 'ticket');
        $modoPedido = $request->input('modo', 'toda');

        $datos = $request->validate([
            'modo' => ['required', 'in:toda,platos,monto'],
            'items' => [Rule::requiredIf($modoPedido === 'platos'), 'nullable', 'array', 'max:200'],
            'items.*.id' => ['required', 'integer'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:99'],
            'monto' => [
                Rule::requiredIf($modoPedido === 'monto'),
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0.01',
                'max:99999999.99',
            ],
            'pagos' => ['required', 'array', 'min:1', 'max:10'],
            'pagos.*.medio_pago_id' => ['required', Rule::exists('medios_pago', 'id')->where('activo', true)],
            'pagos.*.monto' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'pagos.*.recibido' => ['nullable', 'numeric', 'decimal:0,2', 'max:99999999.99'],
            'cliente' => ['nullable', 'string', 'max:150'],
            'tipo_solicitado' => ['required', 'in:ticket,boleta,factura'],
            'documento' => match ($tipoSolicitado) {
                'factura' => ['required', 'digits:11'],
                'boleta' => ['required', 'digits:8'],
                default => ['nullable'],
            },
            'telefono' => match ($tipoSolicitado) {
                'boleta' => ['required', 'digits:9'],
                'factura' => ['nullable', 'digits:9'],
                default => ['nullable'],
            },
        ], [], [
            'modo' => 'forma de cobro',
            'items' => 'platos',
            'monto' => 'monto a cobrar',
            'pagos' => 'pagos',
            'pagos.*.medio_pago_id' => 'medio de pago',
            'pagos.*.monto' => 'monto',
            'pagos.*.recibido' => 'monto recibido',
            'cliente' => 'cliente',
            'tipo_solicitado' => 'tipo de comprobante',
            'documento' => $tipoSolicitado === 'factura' ? 'RUC' : 'DNI',
            'telefono' => 'teléfono',
        ]);

        return DB::transaction(function () use ($request, $cuenta, $datos, $turno) {
            $modo = $datos['modo'];

            // Se bloquea la cuenta: dos cobros a la vez no pueden pasar
            $cuenta = Cuenta::lockForUpdate()->findOrFail($cuenta->id);

            if (!$cuenta->estaActiva()) {
                return $this->alListado($cuenta, 'Esa cuenta ya fue cobrada o anulada.');
            }

            // Solo se cobra cuando ya se pidió la cuenta (o se cerró el pedido de delivery)
            if ($cuenta->estado !== 'por_cobrar') {
                return back()->with('error', 'Primero pide la cuenta para poder cobrar.');
            }

            // Delivery: se cobra completo y con un solo medio de pago, ya con los datos de entrega
            if ($cuenta->tipo === 'delivery') {
                if (!$cuenta->telefono || !$cuenta->direccion) {
                    return back()->with('error', 'Cierra el pedido y completa teléfono y dirección antes de cobrar.');
                }

                if (count($datos['pagos']) > 1) {
                    return back()->with('error', 'El delivery se paga con un solo medio de pago.');
                }

                $modo = 'toda';
            }

            // Platos aún sin cobrar (bloqueados: dos cobros no pueden tomar el mismo plato)
            $pendientes = $cuenta->items()
                ->where('estado', '!=', 'anulado')
                ->whereNull('comprobante_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $totalCuentaC = $this->centimos($cuenta->calcularTotal());
            $saldoC = $totalCuentaC - $cuenta->cobradoCentimos();

            if ($saldoC <= 0) {
                return back()->with('error', 'La cuenta no tiene nada pendiente de cobro.');
            }

            // ¿Cuánto se cobra ahora y qué platos entran en este comprobante?
            $cantidades = []; // id del plato => unidades que se cobran (toda la cuenta y por platos)
            $cobrarC = 0;

            if ($modo === 'toda') {
                $cobrarC = $saldoC;
                foreach ($pendientes as $i) {
                    $cantidades[$i->id] = $i->cantidad;
                }
            } elseif ($modo === 'monto') {
                $cobrarC = $this->centimos($datos['monto']);
            } else {
                foreach ($datos['items'] ?? [] as $sel) {
                    $item = $pendientes->firstWhere('id', (int) $sel['id']);

                    if (!$item || isset($cantidades[$item->id])) {
                        return back()->with('error', 'Alguno de los platos elegidos ya se cobró. Revisa la selección.');
                    }

                    if ((int) $sel['cantidad'] > $item->cantidad) {
                        return back()->with(
                            'error',
                            "Elegiste más unidades de «{$item->nombre}» de las que quedan por cobrar."
                        );
                    }

                    $cantidades[$item->id] = (int) $sel['cantidad'];
                    $cobrarC += $this->centimos($item->precio_unitario) * (int) $sel['cantidad'];
                }
            }

            if ($cobrarC <= 0) {
                return back()->with('error', 'No hay nada que cobrar. Elige platos o indica un monto.');
            }

            if ($cobrarC > $saldoC) {
                return back()->with(
                    'error',
                    'Lo que intentas cobrar (S/ ' . number_format($cobrarC / 100, 2) .
                    ') supera el saldo de la cuenta (S/ ' . number_format($saldoC / 100, 2) . ').'
                );
            }

            $efectivoId = MedioPago::where('nombre', MedioPago::EFECTIVO)->value('id');

            $pagos = [];
            $sumaC = 0;
            $vueltoC = 0;

            foreach ($datos['pagos'] as $p) {
                $montoC = $this->centimos($p['monto']);
                $sumaC += $montoC;
                $recibido = null;
                $vuelto = null;

                // Solo el efectivo puede recibir de más y dar vuelto
                if ((int) $p['medio_pago_id'] === (int) $efectivoId) {
                    $recibidoC = isset($p['recibido']) ? $this->centimos($p['recibido']) : $montoC;

                    if ($recibidoC < $montoC) {
                        return back()->with('error', 'El efectivo recibido no puede ser menor al monto.');
                    }

                    $recibido = $recibidoC / 100;
                    $vuelto = ($recibidoC - $montoC) / 100;
                    $vueltoC += $recibidoC - $montoC;
                }

                $pagos[] = [
                    'medio_pago_id' => $p['medio_pago_id'],
                    'monto' => $montoC / 100,
                    'monto_recibido' => $recibido,
                    'vuelto' => $vuelto,
                ];
            }

            if ($sumaC !== $cobrarC) {
                return back()->with(
                    'error',
                    'Los pagos deben sumar exactamente lo que se cobra (S/ ' . number_format($cobrarC / 100, 2) . ').'
                );
            }

            // Serie del año: se llama como el año y el correlativo vuelve a 1 cada año.
            // Va ANTES de escribir nada: un return dentro de la transacción confirmaría lo ya escrito.
            $anio = (string) now()->year;

            // Si es el primer cobro del año, crea la serie (si dos cobros coinciden, uno la ignora)
            DB::table('series_comprobante')->insertOrIgnore([
                'tipo' => 'recibo',
                'serie' => $anio,
                'siguiente_numero' => 1,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Se bloquea la serie para que el correlativo no se repita ni se salte
            $serie = SerieComprobante::where('tipo', 'recibo')
                ->where('serie', $anio)
                ->lockForUpdate()
                ->first();

            if (!$serie) {
                return back()->with('error', 'No hay una serie de recibos activa. Configúrala antes de cobrar.');
            }

            // ---------- A partir de aquí solo se escribe ----------
            $numero = $serie->siguiente_numero;
            $serie->update(['siguiente_numero' => $numero + 1]);

            $comprobante = Comprobante::create([
                'cuenta_id' => $cuenta->id,
                'turno_id' => $turno->id,
                'user_id' => $request->user()->id,
                'tipo' => $serie->tipo,
                'serie' => $serie->serie,
                'numero' => $numero,
                'total' => $cobrarC / 100,
                'modo' => $modo,
                'cliente' => trim((string) ($datos['cliente'] ?? '')) ?: null,
                'tipo_solicitado' => $datos['tipo_solicitado'],
                'documento' => $datos['tipo_solicitado'] === 'ticket' ? null : ($datos['documento'] ?? null),
                'telefono' => $datos['tipo_solicitado'] === 'ticket'
                    ? null
                    : (trim((string) ($datos['telefono'] ?? '')) ?: null),
                'estado' => 'emitido',
            ]);

            foreach ($pagos as $pago) {
                Pago::create([
                    ...$pago,
                    'cuenta_id' => $cuenta->id,
                    'turno_id' => $turno->id,
                    'comprobante_id' => $comprobante->id,
                    'user_id' => $request->user()->id,
                ]);
            }

            // Se marcan los platos que cobra este comprobante
            foreach ($cantidades as $itemId => $cantidad) {
                $item = $pendientes->firstWhere('id', $itemId);

                if ($cantidad === (int) $item->cantidad) {
                    $item->update(['comprobante_id' => $comprobante->id]);

                    continue;
                }

                // Se cobra solo una parte de las unidades: la fila se divide en dos
                $parte = $item->replicate();
                $parte->cantidad = $cantidad;
                $parte->comprobante_id = $comprobante->id;
                $parte->save();

                $item->update(['cantidad' => $item->cantidad - $cantidad]);
            }

            // La cuenta se cierra solo cuando el saldo llega a cero
            $cerrada = $cobrarC === $saldoC;

            if ($cerrada) {
                $cuenta->update([
                    'estado' => 'pagada',
                    'total' => $totalCuentaC / 100,
                    'pagada_at' => now(),
                ]);
            }

            $mensaje = $cerrada
                ? 'Cuenta cobrada correctamente.'
                : 'Pago registrado. Saldo pendiente: S/ ' . number_format(($saldoC - $cobrarC) / 100, 2) . '.';

            if ($vueltoC > 0) {
                $mensaje .= ' Vuelto: S/ ' . number_format($vueltoC / 100, 2) . '.';
            }

            return redirect()->route('salon.comprobante', $comprobante)->with('success', $mensaje);
        });
    }

    public function comprobante(Comprobante $comprobante): Response
    {
        $comprobante->load(['cuenta.mesa.sala']);
        $cuenta = $comprobante->cuenta;
        $pagos = $comprobante->pagosAsociados();
        $activa = $cuenta->estaActiva();

        return Inertia::render('Salon/Comprobante', [
            'comprobante' => [
                'id' => $comprobante->id,
                'numero' => $comprobante->numero_completo,
                'total' => $comprobante->total,
                'cliente' => $comprobante->cliente,
                'estado' => $comprobante->estado,
                'fecha' => $comprobante->created_at->format('d/m/Y H:i'),
                'mesa' => $cuenta->mesa?->nombre,
                'sala' => $cuenta->mesa?->sala?->nombre,
                'vuelto' => round((float) $pagos->sum('vuelto'), 2),
                'pagos' => $pagos->map(fn($p) => [
                    'id' => $p->id,
                    'medio' => $p->medioPago->nombre,
                    'monto' => $p->monto,
                    'recibido' => $p->monto_recibido,
                    'vuelto' => $p->vuelto,
                ])->values(),
                'tipo_solicitado' => $comprobante->tipo_solicitado,
                'documento' => $comprobante->documento,
                'telefono' => $comprobante->telefono,
                'modo' => $comprobante->modo,
                'cuenta_id' => $cuenta->id,
                'delivery' => $cuenta->tipo === 'delivery',
                'cuenta_activa' => $activa,
                'saldo' => $activa ? $cuenta->saldoCentimos() / 100 : 0,
            ],
        ]);
    }

    private function centimos(float|int|string $valor): int
    {
        return (int) round(((float) $valor) * 100);
    }

    // Dónde volver cuando una cuenta ya no está activa: el mapa o el listado de delivery
    private function alListado(Cuenta $cuenta, string $mensaje): RedirectResponse
    {
        $ruta = $cuenta->tipo === 'delivery' ? 'delivery.index' : 'salon.index';

        return redirect()->route($ruta)->with('error', $mensaje);
    }
}