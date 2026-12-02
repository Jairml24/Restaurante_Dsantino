<?php

namespace App\Http\Controllers;

use App\Models\Comprobante;
use App\Models\Cuenta;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class TicketController extends Controller
{
    // Recibo ya emitido (también sirve para reimprimir)
    public function comprobante(Comprobante $comprobante): View
    {
        $comprobante->load(['cuenta.mesa.sala', 'cuenta.user:id,name', 'user:id,name']);
        $cuenta = $comprobante->cuenta;
        $modo = $comprobante->modo;

        // Por monto no hay platos: el ticket muestra solo el pago a cuenta
        $items = $modo === 'monto' ? collect() : $this->itemsDelComprobante($comprobante);

        $subtotalC = $this->subtotalCentimos($items);
        $totalC = $this->centimos($comprobante->total);

        // El costo de envío (delivery) va en el recibo que cobra toda la cuenta
        $envioC = $modo === 'toda' ? $this->centimos($cuenta->costo_envio) : 0;

        // Si antes se pagó un monto a cuenta, se descuenta de los platos de este recibo
        $abonosC = $modo === 'monto' ? 0 : max(0, $subtotalC + $envioC - $totalC);

        return view('tickets.ticket', [
            'local' => config('restaurante'),
            'esComprobante' => true,
            'modo' => $modo,
            'numero' => $comprobante->numero_completo,
            'anulado' => $comprobante->estado === 'anulado',
            'fecha' => $comprobante->created_at,
            'cliente' => $comprobante->cliente,
            'mesa' => $cuenta->mesa?->nombre,
            'sala' => $cuenta->mesa?->sala?->nombre,
            'mozo' => $cuenta->user->name,
            'cajero' => $comprobante->user->name,
            'items' => $items,
            'subtotal' => $subtotalC / 100,
            'envio' => $envioC / 100,
            'delivery' => $this->datosDelivery($cuenta),
            'abonos' => $abonosC / 100,
            'totalCuenta' => $modo === 'monto' ? $cuenta->calcularTotal() : null,
            'total' => (float) $comprobante->total,
            'pagos' => $comprobante->pagosAsociados(),
        ]);
    }

    // Cuenta para mostrar al cliente: solo lo pendiente, sin número y sin valor de comprobante
    public function precuenta(Cuenta $cuenta): View
    {
        abort_unless($cuenta->estaActiva(), 404);

        $cuenta->load(['mesa.sala', 'user:id,name']);

        $items = $cuenta->items()
            ->where('estado', '!=', 'anulado')
            ->whereNull('comprobante_id')
            ->orderBy('id')
            ->get();

        $pagadoC = $cuenta->cobradoCentimos();
        $saldoC = $this->centimos($cuenta->calcularTotal()) - $pagadoC;
        $subtotalC = $this->subtotalCentimos($items);
        $envioC = $this->centimos($cuenta->costo_envio);

        return view('tickets.ticket', [
            'local' => config('restaurante'),
            'esComprobante' => false,
            'modo' => $pagadoC > 0 ? 'saldo' : null,
            'numero' => null,
            'anulado' => false,
            'fecha' => now(),
            'cliente' => $cuenta->cliente,
            'mesa' => $cuenta->mesa?->nombre,
            'sala' => $cuenta->mesa?->sala?->nombre,
            'mozo' => $cuenta->user->name,
            'cajero' => null,
            'items' => $items,
            'subtotal' => $subtotalC / 100,
            'envio' => $envioC / 100,
            'delivery' => $this->datosDelivery($cuenta),
            'abonos' => max(0, $subtotalC + $envioC - $saldoC) / 100,
            'totalCuenta' => null,
            'total' => $saldoC / 100,
            'pagos' => collect(),
        ]);
    }

    // Datos de entrega: solo si la cuenta es un pedido de delivery
    private function datosDelivery(Cuenta $cuenta): ?array
    {
        if ($cuenta->tipo !== 'delivery') {
            return null;
        }

        return [
            'telefono' => $cuenta->telefono,
            'direccion' => $cuenta->direccion,
        ];
    }

    // Platos que cobró el comprobante. Los recibos anteriores a la división de cuentas
    // no tienen platos enlazados: llevan todos los de la cuenta.
    private function itemsDelComprobante(Comprobante $comprobante): Collection
    {
        $items = $comprobante->items()->orderBy('id')->get();

        if ($items->isEmpty() && $comprobante->modo === 'toda') {
            return $comprobante->cuenta->items()
                ->where('estado', '!=', 'anulado')
                ->orderBy('id')
                ->get();
        }

        return $items;
    }

    private function subtotalCentimos(Collection $items): int
    {
        return (int) $items->sum(fn($i) => $this->centimos($i->precio_unitario) * $i->cantidad);
    }

    private function centimos(float|int|string $valor): int
    {
        return (int) round(((float) $valor) * 100);
    }
}