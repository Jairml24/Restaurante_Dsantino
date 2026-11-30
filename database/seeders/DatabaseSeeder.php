<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesPermisosSeeder::class);
        $this->call(MediosPagoSeeder::class);
        $this->call(SeriesComprobanteSeeder::class);

        // La contraseña solo se asigna al crearlo: volver a sembrar no la restablece
        $admin = User::firstOrCreate(
            ['dni' => 'ADMIN'],
            [
                'name' => 'Administrador',
                'password' => '123456',
                'activo' => true,
            ]
        );

        $admin->update(['activo' => true]);
        $admin->assignRole('Administrador');
    }
}
