<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Promocion;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PromocionController extends Controller
{
    public function index(): Response
    {
        $promociones = Promocion::with('items.producto:id,nombre,precio')->orderBy('nombre')->get();

        // Productos para armar promos: los activos, más los que ya usa alguna promo
        $usados = $promociones->flatMap(fn(Promocion $p) => $p->items->pluck('producto_id'))->unique();

        return Inertia::render('Maestros/Promociones/Index', [
            'promociones' => $promociones->map(fn(Promocion $p) => $this->fila($p))->values(),
            'productos' => Producto::where('activo', true)
                ->orWhereIn('id', $usados)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'precio', 'activo']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$datos, $items] = $this->validar($request);

        DB::transaction(function () use ($datos, $items) {
            $promocion = Promocion::create([...$datos, 'activo' => true]);
            $promocion->items()->createMany($items);
        });

        return back()->with('success', 'Promoción creada correctamente.');
    }

    public function update(Request $request, Promocion $promocion): RedirectResponse
    {
        [$datos, $items] = $this->validar($request, $promocion);

        DB::transaction(function () use ($promocion, $datos, $items) {
            $promocion->update($datos);
            $promocion->items()->delete();
            $promocion->items()->createMany($items);
        });

        return back()->with('success', 'Promoción actualizada correctamente.');
    }

    public function toggleEstado(Promocion $promocion): RedirectResponse
    {
        $promocion->update(['activo' => !$promocion->activo]);

        return back()->with(
            'success',
            $promocion->activo ? 'Promoción activada: ya sale en la carta.' : 'Promoción desactivada: ya no sale en la carta.'
        );
    }

    public function destroy(Promocion $promocion): RedirectResponse
    {
        try {
            $promocion->delete();
        } catch (QueryException $e) {
            // SQLSTATE 23000 = ya se vendió
            if ((string) $e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'No se puede eliminar: la promoción ya se vendió. Desactívala en su lugar.'
                );
            }

            throw $e;
        }

        return back()->with('success', 'Promoción eliminada correctamente.');
    }

    private function fila(Promocion $p): array
    {
        $normalC = (int) $p->items->sum(
            fn($i) => (int) round((float) $i->producto->precio * 100) * $i->cantidad
        );
        $precioC = (int) round((float) $p->precio * 100);

        return [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'descripcion' => $p->descripcion,
            'precio' => $p->precio,
            'activo' => $p->activo,
            'items' => $p->items->map(fn($i) => [
                'producto_id' => $i->producto_id,
                'nombre' => $i->producto->nombre,
                'cantidad' => $i->cantidad,
            ])->values(),
            'contenido' => $p->items->map(fn($i) => "{$i->cantidad}× {$i->producto->nombre}")->implode(' + '),
            'normal' => $normalC / 100,
            'ahorro' => ($normalC - $precioC) / 100,
        ];
    }

    // Devuelve [datos de la promo, líneas de productos]
    private function validar(Request $request, ?Promocion $promocion = null): array
    {
        $descripcion = trim((string) $request->input('descripcion'));

        $request->merge([
            'nombre' => trim((string) $request->input('nombre')),
            'descripcion' => $descripcion === '' ? null : $descripcion,
        ]);

        $validados = $request->validate([
            'nombre' => ['required', 'string', 'max:150', Rule::unique('promociones', 'nombre')->ignore($promocion)],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'precio' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.producto_id' => ['required', 'integer', 'distinct', Rule::exists('productos', 'id')],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'items.required' => 'Agrega al menos un producto a la promoción.',
            'items.min' => 'Agrega al menos un producto a la promoción.',
            'items.*.producto_id.distinct' => 'No repitas el mismo producto: sube su cantidad.',
        ], [
            'nombre' => 'nombre',
            'descripcion' => 'descripción',
            'precio' => 'precio',
            'items.*.producto_id' => 'producto',
            'items.*.cantidad' => 'cantidad',
        ]);

        $items = collect($validados['items'])
            ->map(fn($i) => ['producto_id' => (int) $i['producto_id'], 'cantidad' => (int) $i['cantidad']])
            ->all();

        unset($validados['items']);

        return [$validados, $items];
    }
}