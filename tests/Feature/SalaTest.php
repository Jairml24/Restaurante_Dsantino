<?php

namespace Tests\Feature;

use App\Models\Mesa;
use App\Models\Sala;
use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SalasTest extends TestCase
{
    use RefreshDatabase;

    /** Usuario con el rol Administrador (todos los permisos). */
    private function administrador(): User
    {
        $this->seed(RolesPermisosSeeder::class);

        return User::factory()->create()->assignRole('Administrador');
    }

    /** Usuario con un rol que solo tiene los permisos indicados. */
    private function conPermisos(array $permisos): User
    {
        $this->seed(RolesPermisosSeeder::class);
        $rol = Role::create(['name' => 'Rol de prueba']);
        $rol->givePermissionTo($permisos);

        return User::factory()->create()->assignRole($rol);
    }

    public function test_invitado_no_puede_ver_salas(): void
    {
        $this->get(route('salas.index'))->assertRedirect(route('login'));
    }

    public function test_sin_permiso_recibe_403(): void
    {
        $usuario = $this->conPermisos(['usuarios.ver']);

        $this->actingAs($usuario)->get(route('salas.index'))->assertForbidden();
    }

    public function test_con_el_permiso_ver_puede_entrar(): void
    {
        $usuario = $this->conPermisos(['salas.ver']);

        $this->actingAs($usuario)->get(route('salas.index'))->assertOk();
    }

    public function test_el_listado_va_ordenado_y_cuenta_las_mesas(): void
    {
        $admin = $this->administrador();
        Sala::factory()->create(['nombre' => 'Terraza', 'orden' => 2]);
        $salon = Sala::factory()->create(['nombre' => 'Salón', 'orden' => 1]);
        Mesa::factory()->count(2)->for($salon)->create();

        $this->actingAs($admin)
            ->get(route('salas.index'))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('Salas/Index')
                ->has('salas', 2)
                ->where('salas.0.nombre', 'Salón')
                ->where('salas.0.mesas_count', 2)
                ->where('salas.1.nombre', 'Terraza')
                ->where('salas.1.mesas_count', 0));
    }

    public function test_se_puede_crear_una_sala(): void
    {
        $admin = $this->administrador();

        $this->actingAs($admin)
            ->post(route('salas.store'), ['nombre' => '  Terraza  ', 'orden' => 3])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('salas', ['nombre' => 'Terraza', 'orden' => 3, 'activo' => true]);
    }

    public function test_sin_orden_la_sala_nueva_va_al_final(): void
    {
        $admin = $this->administrador();
        Sala::factory()->create(['orden' => 5]);

        $this->actingAs($admin)
            ->post(route('salas.store'), ['nombre' => 'Barra'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('salas', ['nombre' => 'Barra', 'orden' => 6]);
    }

    public function test_el_nombre_es_obligatorio(): void
    {
        $admin = $this->administrador();

        $this->actingAs($admin)
            ->post(route('salas.store'), ['nombre' => '   '])
            ->assertSessionHasErrors('nombre');

        $this->assertDatabaseCount('salas', 0);
    }

    public function test_el_nombre_no_se_puede_repetir(): void
    {
        $admin = $this->administrador();
        Sala::factory()->create(['nombre' => 'Terraza']);

        $this->actingAs($admin)
            ->post(route('salas.store'), ['nombre' => 'Terraza'])
            ->assertSessionHasErrors('nombre');

        $this->assertDatabaseCount('salas', 1);
    }

    public function test_el_orden_debe_ser_un_entero_no_negativo(): void
    {
        $admin = $this->administrador();

        $this->actingAs($admin)
            ->post(route('salas.store'), ['nombre' => 'A', 'orden' => 'abc'])
            ->assertSessionHasErrors('orden');

        $this->actingAs($admin)
            ->post(route('salas.store'), ['nombre' => 'B', 'orden' => -1])
            ->assertSessionHasErrors('orden');

        $this->assertDatabaseCount('salas', 0);
    }

    public function test_se_puede_editar_una_sala(): void
    {
        $admin = $this->administrador();
        $sala = Sala::factory()->create(['nombre' => 'Salón', 'orden' => 1]);

        $this->actingAs($admin)
            ->put(route('salas.update', $sala), ['nombre' => 'Salón principal', 'orden' => 4])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('salas', ['id' => $sala->id, 'nombre' => 'Salón principal', 'orden' => 4]);
    }

    public function test_al_editar_se_puede_conservar_el_mismo_nombre(): void
    {
        $admin = $this->administrador();
        $sala = Sala::factory()->create(['nombre' => 'Salón', 'orden' => 1]);

        $this->actingAs($admin)
            ->put(route('salas.update', $sala), ['nombre' => 'Salón', 'orden' => 2])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('salas', ['id' => $sala->id, 'orden' => 2]);
    }

    public function test_al_editar_no_se_puede_usar_el_nombre_de_otra_sala(): void
    {
        $admin = $this->administrador();
        Sala::factory()->create(['nombre' => 'Terraza']);
        $sala = Sala::factory()->create(['nombre' => 'Salón']);

        $this->actingAs($admin)
            ->put(route('salas.update', $sala), ['nombre' => 'Terraza'])
            ->assertSessionHasErrors('nombre');
    }

    public function test_al_editar_sin_orden_se_conserva_el_actual(): void
    {
        $admin = $this->administrador();
        $sala = Sala::factory()->create(['nombre' => 'Salón', 'orden' => 7]);

        $this->actingAs($admin)
            ->put(route('salas.update', $sala), ['nombre' => 'Salón', 'orden' => ''])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('salas', ['id' => $sala->id, 'orden' => 7]);
    }

    public function test_se_puede_desactivar_y_activar_una_sala(): void
    {
        $admin = $this->administrador();
        $sala = Sala::factory()->create();

        $this->actingAs($admin)->patch(route('salas.estado', $sala))->assertSessionHas('success');
        $this->assertFalse($sala->fresh()->activo);

        $this->actingAs($admin)->patch(route('salas.estado', $sala))->assertSessionHas('success');
        $this->assertTrue($sala->fresh()->activo);
    }

    public function test_se_puede_eliminar_una_sala_sin_mesas(): void
    {
        $admin = $this->administrador();
        $sala = Sala::factory()->create();

        $this->actingAs($admin)
            ->delete(route('salas.destroy', $sala))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('salas', ['id' => $sala->id]);
    }

    public function test_no_se_elimina_una_sala_con_mesas(): void
    {
        $admin = $this->administrador();
        $sala = Sala::factory()->create();
        Mesa::factory()->for($sala)->create();

        $this->actingAs($admin)
            ->delete(route('salas.destroy', $sala))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('salas', ['id' => $sala->id]);
    }

    public function test_cada_accion_exige_su_permiso(): void
    {
        $sala = Sala::factory()->create();
        $usuario = $this->conPermisos(['salas.ver']); // solo puede mirar

        $this->actingAs($usuario);

        $this->post(route('salas.store'), ['nombre' => 'Nueva'])->assertForbidden();
        $this->put(route('salas.update', $sala), ['nombre' => 'Otro'])->assertForbidden();
        $this->patch(route('salas.estado', $sala))->assertForbidden();
        $this->delete(route('salas.destroy', $sala))->assertForbidden();

        $this->assertDatabaseHas('salas', ['id' => $sala->id, 'nombre' => $sala->nombre, 'activo' => true]);
    }
}