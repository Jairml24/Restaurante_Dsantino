<?php

namespace App\Http\Controllers;

use App\Models\MedioPago;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MedioPagoController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Maestros/MediosPago/Index', [
            'medios' => MedioPago::orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        MedioPago::create([...$this->validar($request), 'activo' => true]);

        return back()->with('success', 'Medio de pago creado correctamente.');
    }

    public function update(Request $request, MedioPago $medioPago): RedirectResponse
    {
        if ($medioPago->es_efectivo) {
            return back()->with('error', 'El medio "Efectivo" es fijo del sistema y no se puede modificar.');
        }
        
        $medioPago->update($this->validar($request, $medioPago));

        return back()->with('success', 'Medio de pago actualizado correctamente.');
    }

    public function toggleEstado(MedioPago $medioPago): RedirectResponse
    {
        $medioPago->update(['activo' => !$medioPago->activo]);

        return back()->with(
            'success',
            $medioPago->activo ? 'Medio de pago activado correctamente.' : 'Medio de pago desactivado correctamente.'
        );
    }

    public function destroy(MedioPago $medioPago): RedirectResponse
    {
        try {
            $medioPago->delete();
        } catch (QueryException $e) {
            // SQLSTATE 23000 = ya se usó en pagos u otros registros
            if ((string) $e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'No se puede eliminar: el medio de pago tiene registros relacionados. Desactívalo en su lugar.'
                );
            }

            throw $e;
        }

        return back()->with('success', 'Medio de pago eliminado correctamente.');
    }

    private function validar(Request $request, ?MedioPago $medioPago = null): array
    {
        $request->merge(['nombre' => trim((string) $request->input('nombre'))]);

        return $request->validate([
            'nombre' => ['required', 'string', 'max:60', Rule::unique('medios_pago', 'nombre')->ignore($medioPago)],
        ], [], [
            'nombre' => 'nombre',
        ]);
    }
}