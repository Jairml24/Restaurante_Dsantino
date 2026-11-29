<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Seguridad/Usuarios/Index', [
            'usuarios' => User::with('roles:id,name')
                ->orderBy('name')
                ->get()
                ->map(fn(User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'dni' => $u->dni,
                    'email' => $u->email,
                    'activo' => $u->activo,
                    'rol' => $u->roles->first()?->name,
                ]),
            'roles' => Role::orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);

        $usuario = User::create([...Arr::except($datos, 'rol'), 'activo' => true]);
        $usuario->syncRoles([$datos['rol']]);

        return back()->with('success', 'Usuario creado correctamente.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $datos = $this->validar($request, $user);

        // Nadie se quita su propio rol (podría quedarse sin acceso)
        if ($request->user()->is($user) && $datos['rol'] !== $user->roles->first()?->name) {
            return back()->with('error', 'No puedes cambiar tu propio rol.');
        }

        $campos = Arr::except($datos, 'rol');

        // Contraseña vacía = no se cambia
        if (blank($campos['password'] ?? null)) {
            unset($campos['password']);
        }

        $user->update($campos);
        $user->syncRoles([$datos['rol']]);

        return back()->with('success', 'Usuario actualizado correctamente.');
    }

    public function toggleEstado(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'No puedes desactivar tu propio usuario.');
        }

        $user->update(['activo' => !$user->activo]);

        return back()->with(
            'success',
            $user->activo ? 'Usuario activado correctamente.' : 'Usuario desactivado correctamente.'
        );
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'No puedes eliminar tu propio usuario.');
        }

        // Siempre debe quedar al menos un administrador
        if ($user->hasRole('Administrador') && User::role('Administrador')->count() <= 1) {
            return back()->with('error', 'No se puede eliminar al único administrador.');
        }

        try {
            // En transacción: si la base rechaza el borrado, también se revierte el retiro del rol
            DB::transaction(fn() => $user->delete());
        } catch (QueryException $e) {
            // SQLSTATE 23000 = la base lo impide porque otras tablas usan a este usuario
            if ((string) $e->getCode() === '23000') {
                return back()->with(
                    'error',
                    'No se puede eliminar: el usuario tiene registros relacionados. Desactívalo en su lugar.'
                );
            }

            throw $e;
        }

        return back()->with('success', 'Usuario eliminado correctamente.');
    }

    /**
     * Validación compartida: $user es null al crear y el usuario al editar.
     */
    private function validar(Request $request, ?User $user = null): array
    {
        $request->merge([
            'dni' => trim((string) $request->input('dni')),
            'email' => filled($request->input('email')) ? mb_strtolower(trim($request->input('email'))) : null,
        ]);

        return $request->validate([
            'dni' => ['required', 'string', 'max:12', 'alpha_num', Rule::unique(User::class)->ignore($user)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user)],
            'rol' => ['required', 'string', Rule::exists('roles', 'name')],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ], [], [
            'dni' => 'DNI',
            'name' => 'nombre',
            'email' => 'correo electrónico',
            'rol' => 'rol',
            'password' => 'contraseña',
        ]);
    }
}