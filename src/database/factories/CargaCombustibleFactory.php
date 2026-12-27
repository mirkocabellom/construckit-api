<?php

namespace Database\Factories;

use App\Models\CargaCombustible;
use App\Models\Equipo;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CargaCombustible>
 */
class CargaCombustibleFactory extends Factory
{
    protected $model = CargaCombustible::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'equipo_id' => Equipo::factory(),
            'user_id' => User::factory(),
            'fecha_carga' => fake()->dateTimeBetween('-1 month'),
            'litros' => fake()->randomFloat(2, 20, 300),
            'costo_total' => fake()->randomFloat(2, 10000, 300000),
            'horometro_registro' => 900.0,
            'observaciones' => fake()->optional()->sentence(),
        ];
    }
}
