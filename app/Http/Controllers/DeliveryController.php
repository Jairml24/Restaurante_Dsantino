<?php

namespace App\Http\Controllers;

use App\Models\Cuenta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryController extends Controller
{
    public function index(): Response
    {
        $pedidos = Cuenta::where('tipo', 'delivery')
            ->whereIn('estado', Cuenta::ESTADOS_ACTIVOS)
            ->with([
                'user:id,name',
                'items' => fn($q) => $q->where('estado', '!=', 'anulado'),
            ])
            ->orderBy('id')
            ->get()
            ->map(function (Cuenta $c) {
                $subtotalC = (int) $c->items->sum(
                    fn($i) => (int) round((float) $i->precio_unitario * 100) * $i->cantidad
                );
                $envioC = (int) round((float) $c->costo_envio * 100);

                return [
                    'id' => $c->id,
                    'estado' => $c->estado,
                    'cliente' => $c->cliente,
                    'telefono' => $c->telefono,
                    'direccion' => $c->direccion,
                    'unidades' => (int) $c->items->sum('cantidad'),
                    'sin_enviar' => (int) $c->items->where('estado', 'pendiente')->sum('cantidad'),
                    'envio' => $envioC / 100,
                    'total' => ($subtotalC + $envioC) / 100,
                    'mozo' => $c->user->name,
                    'hora' => $c->abierta_at->format('H:i'),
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
            'telefono' => ['required', 'string', 'min:6', 'max:20', 'regex:/^[0-9+\s()\-]+$/'],
            'direccion' => ['required', 'string', 'min:5', 'max:255'],
            'costo_envio' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999.99'],
        ], [
            'telefono.regex' => 'El teléfono solo puede tener números, espacios y +.',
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

            $cuenta->update([
                'cliente' => $datos['cliente'],
                'telefono' => $datos['telefono'],
                'direccion' => $datos['direccion'],
                'costo_envio' => $datos['costo_envio'],
                'estado' => 'por_cobrar',
            ]);

            return redirect()->route('salon.cuenta', $cuenta)
                ->with('success', 'Pedido cerrado. Listo para cobrar.');
        });
    }
}