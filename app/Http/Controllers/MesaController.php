<?php

namespace App\Http\Controllers;

use App\Models\Mesa;
use App\Models\Sala;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MesaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Maestros/Mesas/Index', [
            'mesas' => Mesa::query()
                ->join('salas', 'salas.id', '=', 'mesas.sala_id')
                ->orderBy('salas.orden')
                ->orderBy('salas.nombre')
                ->orderBy('mesas.orden')
                ->orderBy('mesas.nombre')
                ->get(['mesas.*', 'salas.nombre as sala_nombre'])
                ->map(fn(Mesa $m) => [
                    'id' => $m->id,
                    'sala_id' => $m->sala_id,
                    'sala' => $m->sala_nombre,
                    'nombre' => $m->nombre,
                    'capacidad' => $m->capacidad,
                    'orden' => $m->orden,
                    'activo' => $m->activo,
                ]),
            'salas' => Sala::orderBy('orden')->orderBy('nombre')->get(['id', 'nombre', 'activo']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);

        // Sin orden indicado: la mesa nueva va al final de su sala
        $datos['orden'] ??= (Mesa::where('sala_id', $datos['sala_id'])->max('orden') ?? 0) + 1;

        Mesa::create([...$datos, 'activo' => true]);

        return back()->with('success', 'Mesa creada correctamente.');
    }

    public function update(Request $request, Mesa $mesa): RedirectResponse
    {
        $datos = $this->validar($request, $mesa);

        // Orden vacío = se conserva el actual
        $datos['orden'] ??= $mesa->orden;

        $mesa->update($datos);

        return back()->with('success', 'Mesa actualizada correctamente.');
    }

    public function toggleEstado(Mesa $mesa): RedirectResponse
    {
        $mesa->update(['activo' => !$mesa->activo]);

        return back()->with(
            'success',
            $mesa->activo ? 'Mesa activada correctamente.' : 'Mesa desactivada correctamente.'
        );
    }

    public function destroy(Mesa $mesa): RedirectResponse
    {
        try {
            $mesa->delete();
        } catch (QueryException $e) {
            // SQLSTATE 23000 = la base lo impide porque otras tablas usan esta mesa (cuentas, pedidos...)
            if ((string) $e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'No se puede eliminar: la mesa tiene registros relacionados. Desactívala en su lugar.'
                );
            }

            throw $e;
        }

        return back()->with('success', 'Mesa eliminada correctamente.');
    }

    /**
     * Validación compartida: $mesa es null al crear y la mesa al editar.
     */
    private function validar(Request $request, ?Mesa $mesa = null): array
    {
        $request->merge(['nombre' => trim((string) $request->input('nombre'))]);

        // La sala debe existir y estar activa; al editar se permite conservar la sala actual aunque esté inactiva
        $regla = Rule::exists('salas', 'id');
        if (!$mesa || (int) $request->input('sala_id') !== $mesa->sala_id) {
            $regla->where('activo', true);
        }

        return $request->validate([
            'sala_id' => ['required', $regla],
            'nombre' => [
                'required',
                'string',
                'max:30',
                // no se repite dentro de la misma sala
                Rule::unique('mesas', 'nombre')->where('sala_id', $request->input('sala_id'))->ignore($mesa),
            ],
            'capacidad' => ['required', 'integer', 'min:1', 'max:99'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [], [
            'sala_id' => 'sala',
            'nombre' => 'nombre',
            'capacidad' => 'capacidad',
            'orden' => 'orden',
        ]);
    }
}