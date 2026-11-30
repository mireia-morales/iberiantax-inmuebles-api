<?php

namespace Database\Factories;

use App\Enums\CategoriaGasto;
use App\Models\Gasto;
use App\Models\Inmueble;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gasto>
 */
class GastoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inmueble_id' => Inmueble::factory(),
            'categoria' => fake()->randomElement(CategoriaGasto::cases())->value,
            'importe' => fake()->randomFloat(2, 1, 5000),
            'fecha' => fake()->dateTimeBetween('-5 years', 'now')->format('Y-m-d'),
            'descripcion' => fake()->optional()->sentence(),
        ];
    }
}