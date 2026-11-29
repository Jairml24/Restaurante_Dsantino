<?php

namespace Database\Factories;

use App\Models\Sala;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sala> */
class SalaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->words(2, true),
            'orden' => 0,
            'activo' => true,
        ];
    }

    public function inactiva(): static
    {
        return $this->state(fn() => ['activo' => false]);
    }
}