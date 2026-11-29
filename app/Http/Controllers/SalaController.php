<?php

namespace App\Http\Controllers;

use App\Models\Sala;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SalaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Maestros/Salas/Index', [
            'salas' => Sala::withCount('mesas')
                ->orderBy('orden')
                ->orderBy('nombre')
                ->get()
                ->map(fn(Sala $s) => [
                    'id' => $s->id,
                    'nombre' => $s->nombre,
                    'orden' => $s->orden,
                    'activo' => $s->activo,
                    'mesas_count' => $s->mesas_count,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);

        // Sin orden indicado: la sala nueva va al final
        $datos['orden'] ??= (Sala::max('orden') ?? 0) + 1;

        Sala::create([...$datos, 'activo' => true]);

        return back()->with('success', 'Sala creada correctamente.');
    }

    public function update(Request $request, Sala $sala): RedirectResponse
    {
        $datos = $this->validar($request, $sala);

        // Orden vacío = se conserva el actual
        $datos['orden'] ??= $sala->orden;

        $sala->update($datos);

        return back()->with('success', 'Sala actualizada correctamente.');
    }

    public function toggleEstado(Sala $sala): RedirectResponse
    {
        $sala->update(['activo' => !$sala->activo]);

        return back()->with(
            'success',
            $sala->activo ? 'Sala activada correctamente.' : 'Sala desactivada correctamente.'
        );
    }

    public function destroy(Sala $sala): RedirectResponse
    {
        try {
            $sala->delete();
        } catch (QueryException $e) {
            // SQLSTATE 23000 = la base lo impide porque otras tablas usan esta sala (mesas, etc.)
            if ((string) $e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'No se puede eliminar: la sala tiene mesas u otros registros relacionados. Desactívala en su lugar.'
                );
            }

            throw $e;
        }

        return back()->with('success', 'Sala eliminada correctamente.');
    }

    /**
     * Validación compartida: $sala es null al crear y la sala al editar.
     */
    private function validar(Request $request, ?Sala $sala = null): array
    {
        $request->merge(['nombre' => trim((string) $request->input('nombre'))]);

        return $request->validate([
            'nombre' => ['required', 'string', 'max:60', Rule::unique(Sala::class)->ignore($sala)],
            'orden' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [], [
            'nombre' => 'nombre',
            'orden' => 'orden',
        ]);
    }
}