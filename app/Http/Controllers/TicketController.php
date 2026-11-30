<?php

namespace App\Http\Controllers;

use App\Models\Comprobante;
use App\Models\Cuenta;
use Illuminate\Contracts\View\View;

class TicketController extends Controller
{
    // Recibo ya emitido (también sirve para reimprimir)
    public function comprobante(Comprobante $comprobante): View
    {
        $comprobante->load(['cuenta.mesa.sala', 'cuenta.user:id,name', 'user:id,name']);
        $cuenta = $comprobante->cuenta;

        return view('tickets.ticket', [
            'local' => config('restaurante'),
            'esComprobante' => true,
            'numero' => $comprobante->numero_completo,
            'anulado' => $comprobante->estado === 'anulado',
            'fecha' => $comprobante->created_at,
            'cliente' => $comprobante->cliente,
            'mesa' => $cuenta->mesa?->nombre,
            'sala' => $cuenta->mesa?->sala?->nombre,
            'mozo' => $cuenta->user->name,
            'cajero' => $comprobante->user->name,
            'items' => $this->items($cuenta),
            'total' => (float) $comprobante->total,
            'pagos' => $cuenta->pagos()->with('medioPago:id,nombre')->orderBy('id')->get(),
        ]);
    }

    // Cuenta para mostrar al cliente: sin número y sin valor de comprobante
    public function precuenta(Cuenta $cuenta): View
    {
        abort_unless($cuenta->estaActiva(), 404);

        $cuenta->load(['mesa.sala', 'user:id,name']);

        return view('tickets.ticket', [
            'local' => config('restaurante'),
            'esComprobante' => false,
            'numero' => null,
            'anulado' => false,
            'fecha' => now(),
            'cliente' => null,
            'mesa' => $cuenta->mesa?->nombre,
            'sala' => $cuenta->mesa?->sala?->nombre,
            'mozo' => $cuenta->user->name,
            'cajero' => null,
            'items' => $this->items($cuenta),
            'total' => $cuenta->calcularTotal(),
            'pagos' => collect(),
        ]);
    }

    private function items(Cuenta $cuenta)
    {
        return $cuenta->items()->where('estado', '!=', 'anulado')->orderBy('id')->get();
    }
}