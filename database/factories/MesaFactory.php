<?php

namespace Database\Factories;

use App\Models\Mesa;
use App\Models\Sala;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Mesa> */
class MesaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sala_id' => Sala::factory(),
            'nombre' => (string) fake()->unique()->numberBetween(1, 9999),
            'capacidad' => 4,
            'orden' => 0,
            'activo' => true,
        ];
    }
}