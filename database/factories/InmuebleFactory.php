<?php

namespace Database\Factories;

use App\Models\Inmueble;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inmueble>
 */
class InmuebleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'referencia_catastral' => fake()->unique()->regexify('[A-Za-z0-9]{20}'),
            'direccion' => fake()->address(),
        ];
    }
}