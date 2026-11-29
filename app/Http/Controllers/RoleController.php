<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    private const PROTEGIDO = 'Administrador';

    public function index(): Response
    {
        $roles = Role::withCount(['users', 'permissions'])
            ->with('permissions:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'users_count' => $r->users_count,
                'permissions_count' => $r->permissions_count,
                'permisos' => $r->permissions->pluck('name')->values(),
                'protegido' => $r->name === self::PROTEGIDO,
            ]);

        // Catálogo agrupado por módulo (sale de config/permisos.php)
        $catalogo = collect(config('permisos'))
            ->map(fn ($def, $modulo) => [
                'modulo' => $modulo,
                'etiqueta' => $def['etiqueta'],
                'permisos' => collect($def['permisos'])
                    ->map(fn ($etiqueta, $accion) => ['name' => "{$modulo}.{$accion}", 'etiqueta' => $etiqueta])
                    ->values(),
            ])
            ->values();

        return Inertia::render('Seguridad/Roles/Index', [
            'roles' => $roles,
            'catalogo' => $catalogo,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);

        $rol = Role::create(['name' => $datos['name'], 'guard_name' => 'web']);
        $rol->syncPermissions($datos['permisos'] ?? []);

        return back()->with('success', 'Rol creado correctamente.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->name === self::PROTEGIDO) {
            return back()->with('error', 'El rol Administrador no se puede modificar.');
        }

        $datos = $this->validar($request, $role);

        $role->update(['name' => $datos['name']]);
        $role->syncPermissions($datos['permisos'] ?? []);

        return back()->with('success', 'Rol actualizado correctamente.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->name === self::PROTEGIDO) {
            return back()->with('error', 'El rol Administrador no se puede eliminar.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'No se puede eliminar un rol que tiene usuarios asignados.');
        }

        $role->delete();

        return back()->with('success', 'Rol eliminado correctamente.');
    }

    /**
     * Validación compartida: $role es null al crear y el rol al editar.
     */
    private function validar(Request $request, ?Role $role = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('roles', 'name')->ignore($role)],
            'permisos' => ['nullable', 'array'],
            'permisos.*' => ['string', Rule::in(Permission::pluck('name')->all())],
        ], [], [
            'name' => 'nombre del rol',
            'permisos' => 'permisos',
        ]);
    }
}
