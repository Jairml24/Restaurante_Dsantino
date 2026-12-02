<?php

namespace App\Http\Controllers;

use App\Models\Comprobante;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SunatController extends Controller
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

        if ($desde->gt($hasta)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }

        // Solo lo que el cliente pidió como boleta o factura y sigue vigente (los anulados no se declaran)
        $base = Comprobante::whereIn('tipo_solicitado', ['boleta', 'factura'])
            ->where('estado', 'emitido');

        $comprobantes = (clone $base)
            ->with(['cuenta.mesa.sala', 'sunatPor:id,name'])
            ->whereBetween('created_at', [$desde, $hasta])
            ->orderBy('id')
            ->limit(self::LIMITE)
            ->get();

        // Pendientes de días anteriores al rango: para que no se queden olvidados
        $anteriores = (clone $base)->whereNull('sunat_enviado_at')->where('created_at', '<', $desde);
        $pendientesAntes = (clone $anteriores)->count();
        $primeraPendiente = $pendientesAntes > 0 ? Carbon::parse($anteriores->min('created_at'))->toDateString() : null;

        $filas = $comprobantes->map(function (Comprobante $c) {
            $mesa = $c->cuenta?->mesa
                ? $c->cuenta->mesa->nombre.($c->cuenta->mesa->sala ? ' · '.$c->cuenta->mesa->sala->nombre : '')
                : '—';

            return [
                'id' => $c->id,
                'numero' => $c->numero_completo,
                'fecha_hora' => $c->created_at->format('d/m/Y H:i'),
                'mesa' => $mesa,
                'tipo' => $c->tipo_solicitado === 'factura' ? 'Factura' : 'Boleta',
                'documento' => $c->documento,
                'cliente' => $c->cliente,
                'telefono' => $c->telefono,
                'total' => $c->total,
                'enviado' => $c->sunat_enviado_at !== null,
                'sunat_comprobante' => $c->sunat_comprobante,
                'enviado_at' => $c->sunat_enviado_at?->format('d/m/Y H:i'),
                'enviado_por' => $c->sunatPor?->name,
            ];
        });

        return Inertia::render('Caja/Sunat/Index', [
            'comprobantes' => $filas,
            'filtros' => [
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
            ],
            'pendientes_antes' => $pendientesAntes,
            'primera_pendiente' => $primeraPendiente,
            'limite_alcanzado' => $comprobantes->count() >= self::LIMITE,
        ]);
    }

    public function marcar(Request $request, Comprobante $comprobante): RedirectResponse
    {
        $request->merge(['sunat_comprobante' => trim((string) $request->input('sunat_comprobante'))]);

        $datos = $request->validate([
            'sunat_comprobante' => ['nullable', 'string', 'max:30'],
        ], [], ['sunat_comprobante' => 'comprobante de SUNAT']);

        return DB::transaction(function () use ($request, $comprobante, $datos) {
            $c = Comprobante::lockForUpdate()->findOrFail($comprobante->id);

            if (!in_array($c->tipo_solicitado, ['boleta', 'factura'], true)) {
                return back()->with('error', 'Este recibo es un ticket simple: no se declara en SUNAT.');
            }

            if ($c->estado !== 'emitido') {
                return back()->with('error', 'Este recibo está anulado.');
            }

            if ($c->sunat_enviado_at !== null) {
                return back()->with('error', 'Este recibo ya fue marcado como declarado.');
            }

            $c->update([
                'sunat_enviado_at' => now(),
                'sunat_enviado_por' => $request->user()->id,
                'sunat_comprobante' => $datos['sunat_comprobante'] !== '' ? $datos['sunat_comprobante'] : null,
            ]);

            return back()->with('success', "Recibo {$c->numero_completo} marcado como declarado en SUNAT.");
        });
    }

    // Por si se marcó por error
    public function desmarcar(Comprobante $comprobante): RedirectResponse
    {
        return DB::transaction(function () use ($comprobante) {
            $c = Comprobante::lockForUpdate()->findOrFail($comprobante->id);

            if ($c->sunat_enviado_at === null) {
                return back()->with('error', 'Este recibo ya estaba pendiente.');
            }

            $c->update([
                'sunat_enviado_at' => null,
                'sunat_enviado_por' => null,
                'sunat_comprobante' => null,
            ]);

            return back()->with('success', "Recibo {$c->numero_completo} volvió a pendiente de envío.");
        });
    }
}