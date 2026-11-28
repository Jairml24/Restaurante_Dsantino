<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Spatie\Permission\Models\Permission;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
                'roles' => fn () => $user ? $user->getRoleNames()->values() : [],
                'permisos' => fn () => $this->permisos($user),
            ],
            'flash' => [
                'success' => fn() => $request->session()->get('success'),
                'error' => fn() => $request->session()->get('error'),
            ],
        ];
    }

    /**
     * Lista de permisos del usuario (el Administrador los tiene todos).
     *
     * @return array<int, string>
     */
    private function permisos($user): array
    {
        if (! $user) {
            return [];
        }

        if ($user->hasRole('Administrador')) {
            return Permission::pluck('name')->values()->all();
        }

        return $user->getAllPermissions()->pluck('name')->values()->all();
    }
}
