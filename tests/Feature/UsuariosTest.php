<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    /** Crea un usuario con el rol Administrador (todos los permisos). */
    private function administrador(): User
    {
        $this->seed(RolesPermisosSeeder::class);

        return User::factory()->create()->assignRole('Administrador');
    }

    public function test_invitado_no_puede_ver_usuarios(): void
    {
        $this->get(route('usuarios.index'))->assertRedirect(route('login'));
    }

    public function test_sin_permiso_recibe_403(): void
    {
        $this->seed(RolesPermisosSeeder::class);
        $mozo = User::factory()->create()->assignRole(Role::create(['name' => 'Mozo']));

        $this->actingAs($mozo)->get(route('usuarios.index'))->assertForbidden();
    }

    public function test_con_el_permiso_ver_puede_entrar(): void
    {
        $this->seed(RolesPermisosSeeder::class);
        $rol = Role::create(['name' => 'Supervisor']);
        $rol->givePermissionTo('usuarios.ver');
        $supervisor = User::factory()->create()->assignRole($rol);

        $this->actingAs($supervisor)->get(route('usuarios.index'))->assertOk();
    }

    public function test_se_muestra_el_listado(): void
    {
        $admin = $this->administrador();
        User::factory()->count(2)->create();

        $this->actingAs($admin)
            ->get(route('usuarios.index'))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('Usuarios/Index')
                ->has('usuarios', 3)
                ->has('roles'));
    }

    public function test_se_puede_crear_un_usuario_con_rol(): void
    {
        $admin = $this->administrador();
        Role::create(['name' => 'Cajero']);

        $this->actingAs($admin)
            ->post(route('usuarios.store'), [
                'dni' => '12345678',
                'name' => 'Ana Torres',
                'email' => 'ANA@example.com',
                'rol' => 'Cajero',
                'password' => 'secreto123',
                'password_confirmation' => 'secreto123',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'dni' => '12345678',
            'email' => 'ana@example.com',
            'activo' => true,
        ]);
        $this->assertTrue(User::where('dni', '12345678')->first()->hasRole('Cajero'));
    }

    public function test_el_rol_es_obligatorio_y_debe_existir(): void
    {
        $admin = $this->administrador();

        $this->actingAs($admin)
            ->post(route('usuarios.store'), [
                'dni' => '12345678',
                'name' => 'Ana Torres',
                'rol' => 'NoExiste',
                'password' => 'secreto123',
                'password_confirmation' => 'secreto123',
            ])
            ->assertSessionHasErrors('rol');
    }

    public function test_el_dni_no_se_puede_repetir(): void
    {
        $admin = $this->administrador();
        User::factory()->create(['dni' => '12345678']);

        $this->actingAs($admin)
            ->post(route('usuarios.store'), [
                'dni' => '12345678',
                'name' => 'Otra Persona',
                'rol' => 'Administrador',
                'password' => 'secreto123',
                'password_confirmation' => 'secreto123',
            ])
            ->assertSessionHasErrors('dni');
    }

    public function test_editar_sin_contrasena_no_la_cambia(): void
    {
        $admin = $this->administrador();
        $usuario = User::factory()->create()->assignRole('Administrador');
        $claveAnterior = $usuario->password;

        $this->actingAs($admin)
            ->put(route('usuarios.update', $usuario), [
                'dni' => $usuario->dni,
                'name' => 'Nombre Nuevo',
                'email' => $usuario->email,
                'rol' => 'Administrador',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertSessionHasNoErrors();

        $usuario->refresh();

        $this->assertSame('Nombre Nuevo', $usuario->name);
        $this->assertSame($claveAnterior, $usuario->password);
    }

    public function test_editar_con_contrasena_nueva_la_cambia(): void
    {
        $admin = $this->administrador();
        $usuario = User::factory()->create()->assignRole('Administrador');
        $claveAnterior = $usuario->password;

        $this->actingAs($admin)
            ->put(route('usuarios.update', $usuario), [
                'dni' => $usuario->dni,
                'name' => $usuario->name,
                'email' => $usuario->email,
                'rol' => 'Administrador',
                'password' => 'nueva-clave-123',
                'password_confirmation' => 'nueva-clave-123',
            ])
            ->assertSessionHasNoErrors();

        $this->assertNotSame($claveAnterior, $usuario->refresh()->password);
    }

    public function test_se_puede_cambiar_el_rol_de_otro_usuario(): void
    {
        $admin = $this->administrador();
        Role::create(['name' => 'Cajero']);
        $usuario = User::factory()->create()->assignRole('Administrador');

        $this->actingAs($admin)
            ->put(route('usuarios.update', $usuario), [
                'dni' => $usuario->dni,
                'name' => $usuario->name,
                'email' => $usuario->email,
                'rol' => 'Cajero',
            ])
            ->assertSessionHasNoErrors();

        $usuario->refresh();
        $this->assertTrue($usuario->hasRole('Cajero'));
        $this->assertFalse($usuario->hasRole('Administrador'));
    }

    public function test_nadie_puede_cambiar_su_propio_rol(): void
    {
        $admin = $this->administrador();
        Role::create(['name' => 'Cajero']);

        $this->actingAs($admin)
            ->put(route('usuarios.update', $admin), [
                'dni' => $admin->dni,
                'name' => $admin->name,
                'email' => $admin->email,
                'rol' => 'Cajero',
            ])
            ->assertSessionHas('error');

        $this->assertTrue($admin->refresh()->hasRole('Administrador'));
    }

    public function test_se_puede_desactivar_y_activar_a_otro_usuario(): void
    {
        $admin = $this->administrador();
        $usuario = User::factory()->create();

        $this->actingAs($admin)->patch(route('usuarios.estado', $usuario));
        $this->assertFalse($usuario->refresh()->activo);

        $this->actingAs($admin)->patch(route('usuarios.estado', $usuario));
        $this->assertTrue($usuario->refresh()->activo);
    }

    public function test_nadie_puede_desactivarse_a_si_mismo(): void
    {
        $admin = $this->administrador();

        $this->actingAs($admin)
            ->patch(route('usuarios.estado', $admin))
            ->assertSessionHas('error');

        $this->assertTrue($admin->refresh()->activo);
    }

    public function test_un_usuario_inactivo_no_puede_iniciar_sesion(): void
    {
        $usuario = User::factory()->inactivo()->create();

        $this->post(route('login.try'), [
            'dni' => $usuario->dni,
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_un_usuario_desactivado_con_sesion_abierta_es_sacado_del_sistema(): void
    {
        $usuario = User::factory()->inactivo()->create();

        $this->actingAs($usuario)
            ->get(route('inicio'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_se_puede_eliminar_un_usuario(): void
    {
        $admin = $this->administrador();
        $usuario = User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('usuarios.destroy', $usuario))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $usuario->id]);
    }

    public function test_nadie_puede_eliminarse_a_si_mismo(): void
    {
        $admin = $this->administrador();

        $this->actingAs($admin)
            ->delete(route('usuarios.destroy', $admin))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_no_se_elimina_al_unico_administrador(): void
    {
        $admin = $this->administrador();
        $rol = Role::create(['name' => 'Jefe']);
        $rol->givePermissionTo('usuarios.eliminar');
        $jefe = User::factory()->create()->assignRole($rol);

        $this->actingAs($jefe)
            ->delete(route('usuarios.destroy', $admin))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_sin_permiso_no_puede_eliminar(): void
    {
        $this->seed(RolesPermisosSeeder::class);
        $mozo = User::factory()->create()->assignRole(Role::create(['name' => 'Mozo']));
        $otro = User::factory()->create();

        $this->actingAs($mozo)
            ->delete(route('usuarios.destroy', $otro))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $otro->id]);
    }
}