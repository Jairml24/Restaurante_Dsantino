<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductoController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Maestros/Productos/Index', [
            'productos' => Producto::query()
                ->join('categorias', 'categorias.id', '=', 'productos.categoria_id')
                ->orderBy('categorias.orden')
                ->orderBy('categorias.nombre')
                ->orderBy('productos.nombre')
                ->get(['productos.*', 'categorias.nombre as categoria_nombre'])
                ->map(fn(Producto $p) => [
                    'id' => $p->id,
                    'categoria_id' => $p->categoria_id,
                    'categoria' => $p->categoria_nombre,
                    'nombre' => $p->nombre,
                    'descripcion' => $p->descripcion,
                    'precio' => $p->precio,
                    'disponible' => $p->disponible,
                    'activo' => $p->activo,
                ]),
            'categorias' => Categoria::orderBy('orden')->orderBy('nombre')->get(['id', 'nombre', 'activo']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Producto::create([...$this->validar($request), 'disponible' => true, 'activo' => true]);

        return back()->with('success', 'Producto creado correctamente.');
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $producto->update($this->validar($request, $producto));

        return back()->with('success', 'Producto actualizado correctamente.');
    }

    public function toggleDisponibilidad(Producto $producto): RedirectResponse
    {
        $producto->update(['disponible' => !$producto->disponible]);

        return back()->with(
            'success',
            $producto->disponible ? 'Producto marcado como disponible.' : 'Producto marcado como agotado.'
        );
    }

    public function toggleEstado(Producto $producto): RedirectResponse
    {
        $producto->update(['activo' => !$producto->activo]);

        return back()->with(
            'success',
            $producto->activo ? 'Producto activado correctamente.' : 'Producto desactivado correctamente.'
        );
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        try {
            $producto->delete();
        } catch (QueryException $e) {
            // SQLSTATE 23000 = ya se vendió o tiene otros registros relacionados
            if ((string) $e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'No se puede eliminar: el producto tiene registros relacionados. Desactívalo en su lugar.'
                );
            }

            throw $e;
        }

        return back()->with('success', 'Producto eliminado correctamente.');
    }

    private function validar(Request $request, ?Producto $producto = null): array
    {
        $descripcion = trim((string) $request->input('descripcion'));

        $request->merge([
            'nombre' => trim((string) $request->input('nombre')),
            'descripcion' => $descripcion === '' ? null : $descripcion,
        ]);

        // La categoría debe estar activa; al editar se permite conservar la actual aunque esté inactiva
        $regla = Rule::exists('categorias', 'id');
        if (!$producto || (int) $request->input('categoria_id') !== $producto->categoria_id) {
            $regla->where('activo', true);
        }

        return $request->validate([
            'categoria_id' => ['required', $regla],
            'nombre' => [
                'required',
                'string',
                'max:150',
                // no se repite dentro de la misma categoría
                Rule::unique('productos', 'nombre')
                    ->where('categoria_id', $request->input('categoria_id'))
                    ->ignore($producto),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'precio' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
        ], [], [
            'categoria_id' => 'categoría',
            'nombre' => 'nombre',
            'descripcion' => 'descripción',
            'precio' => 'precio',
        ]);
    }
}