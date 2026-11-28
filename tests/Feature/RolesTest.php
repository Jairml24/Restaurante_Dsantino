<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    private function administrador(): User
    {
        $this->seed(RolesPermisosSeeder::class);

        return User::factory()->create()->assignRole('Administrador');
    }

    public function test_sin_permiso_no_puede_ver_roles(): void
    {
        $this->seed(RolesPermisosSeeder::class);
        $mozo = User::factory()->create()->assignRole(Role::create(['name' => 'Mozo']));

        $this->actingAs($mozo)->get(route('roles.index'))->assertForbidden();
    }

    public function test_se_muestra_el_listado_con_el_catalogo(): void
    {
        $admin = $this->administrador();

        $this->actingAs($admin)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Roles/Index')
                ->has('roles', 1)
                ->has('catalogo'));
    }

    public function test_se_puede_crear_un_rol_con_permisos(): void
    {
        $admin = $this->administrador();

        $this->actingAs($admin)
            ->post(route('roles.store'), [
                'name' => 'Cajero',
                'permisos' => ['usuarios.ver'],
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $rol = Role::findByName('Cajero');
        $this->assertTrue($rol->hasPermissionTo('usuarios.ver'));
        $this->assertFalse($rol->hasPermissionTo('usuarios.crear'));
    }

    public function test_no_se_aceptan_permisos_inventados(): void
    {
        $admin = $this->administrador();

        $this->actingAs($admin)
            ->post(route('roles.store'), [
                'name' => 'Raro',
                'permisos' => ['cosa.inventada'],
            ])
            ->assertSessionHasErrors('permisos.0');
    }

    public function test_el_nombre_del_rol_no_se_puede_repetir(): void
    {
        $admin = $this->administrador();
        Role::create(['name' => 'Cajero']);

        $this->actingAs($admin)
            ->post(route('roles.store'), ['name' => 'Cajero', 'permisos' => []])
            ->assertSessionHasErrors('name');
    }

    public function test_se_puede_editar_un_rol(): void
    {
        $admin = $this->administrador();
        $rol = Role::create(['name' => 'Cajero']);

        $this->actingAs($admin)
            ->put(route('roles.update', $rol), [
                'name' => 'Cajero principal',
                'permisos' => ['usuarios.ver', 'usuarios.crear'],
            ])
            ->assertSessionHasNoErrors();

        $rol->refresh();
        $this->assertSame('Cajero principal', $rol->name);
        $this->assertTrue($rol->hasPermissionTo('usuarios.crear'));
    }

    public function test_el_rol_administrador_no_se_puede_editar_ni_eliminar(): void
    {
        $admin = $this->administrador();
        $rolAdmin = Role::findByName('Administrador');

        $this->actingAs($admin)
            ->put(route('roles.update', $rolAdmin), ['name' => 'Otro', 'permisos' => []])
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->delete(route('roles.destroy', $rolAdmin))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['name' => 'Administrador']);
    }

    public function test_no_se_elimina_un_rol_con_usuarios(): void
    {
        $admin = $this->administrador();
        $rol = Role::create(['name' => 'Cajero']);
        User::factory()->create()->assignRole($rol);

        $this->actingAs($admin)
            ->delete(route('roles.destroy', $rol))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['name' => 'Cajero']);
    }

    public function test_se_elimina_un_rol_sin_usuarios(): void
    {
        $admin = $this->administrador();
        $rol = Role::create(['name' => 'Cajero']);

        $this->actingAs($admin)
            ->delete(route('roles.destroy', $rol))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('roles', ['name' => 'Cajero']);
    }
}
