<?php

namespace App\Http\Controllers;

use App\Models\Respaldo;
use App\Services\RespaldoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RespaldoController extends Controller
{
    public function index(): Response
    {
        $respaldos = Respaldo::with('usuario:id,name')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn(Respaldo $r) => [
                'id' => $r->id,
                'fecha' => $r->created_at->toIso8601String(),
                'archivo' => $r->archivo,
                'tamano' => $r->tamano,
                'origen' => $r->origen,
                'usuario' => $r->usuario?->name,
                'estado' => $r->estado,
                'mensaje' => $r->mensaje,
                'existe' => $r->existe(),
            ]);

        return Inertia::render('Seguridad/Respaldos/Index', [
            'respaldos' => $respaldos,
            'ultimo_ok' => Respaldo::where('estado', 'ok')->latest('id')->first()?->created_at->toIso8601String(),
            'carpeta' => config('respaldos.ruta'),
            'copia_extra' => config('respaldos.copia_extra'),
            'conservar' => (int) config('respaldos.conservar'),
        ]);
    }

    public function store(Request $request, RespaldoService $servicio): RedirectResponse
    {
        set_time_limit(600);

        try {
            $respaldo = $servicio->crear('manual', $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($respaldo->estado !== 'ok') {
            return back()->with('error', 'No se pudo crear la copia: ' . $respaldo->mensaje);
        }

        return back()->with(
            'success',
            'Copia de seguridad creada correctamente.' . ($respaldo->mensaje ? ' ' . $respaldo->mensaje : '')
        );
    }

    public function descargar(Respaldo $respaldo): BinaryFileResponse|RedirectResponse
    {
        if ($respaldo->estado !== 'ok' || !$respaldo->existe()) {
            return back()->with('error', 'El archivo de esa copia ya no está en el servidor.');
        }

        return response()->download($respaldo->ruta(), basename($respaldo->archivo));
    }

    public function destroy(Respaldo $respaldo, RespaldoService $servicio): RedirectResponse
    {
        $servicio->borrarArchivos($respaldo);
        $respaldo->delete();

        return back()->with('success', 'Copia eliminada correctamente.');
    }
}