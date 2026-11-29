<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoriaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Maestros/Categorias/Index', [
            'categorias' => Categoria::withCount('productos')->orderBy('orden')->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);

        // Sin orden indicado: la categoría nueva va al final
        $datos['orden'] ??= (Categoria::max('orden') ?? 0) + 1;

        Categoria::create([...$datos, 'activo' => true]);

        return back()->with('success', 'Categoría creada correctamente.');
    }

    public function update(Request $request, Categoria $categoria): RedirectResponse
    {
        $datos = $this->validar($request, $categoria);

        // Orden vacío = se conserva el actual
        $datos['orden'] ??= $categoria->orden;

        $categoria->update($datos);

        return back()->with('success', 'Categoría actualizada correctamente.');
    }

    public function toggleEstado(Categoria $categoria): RedirectResponse
    {
        $categoria->update(['activo' => !$categoria->activo]);

        return back()->with(
            'success',
            $categoria->activo ? 'Categoría activada correctamente.' : 'Categoría desactivada correctamente.'
        );
    }

    public function destroy(Categoria $categoria): RedirectResponse
    {
        try {
            $categoria->delete();
        } catch (QueryException $e) {
            // SQLSTATE 23000 = la base lo impide porque hay productos en esta categoría
            if ((string) $e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'No se puede eliminar: la categoría tiene productos u otros registros relacionados. Desactívala en su lugar.'
                );
            }

            throw $e;
        }

        return back()->with('success', 'Categoría eliminada correctamente.');
    }

    private function validar(Request $request, ?Categoria $categoria = null): array
    {
        $request->merge(['nombre' => trim((string) $request->input('nombre'))]);

        return $request->validate([
            'nombre' => ['required', 'string', 'max:80', Rule::unique('categorias', 'nombre')->ignore($categoria)],
            'orden' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [], [
            'nombre' => 'nombre',
            'orden' => 'orden',
        ]);
    }
}