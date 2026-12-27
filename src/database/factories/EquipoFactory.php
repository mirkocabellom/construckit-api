<?php

namespace Database\Factories;

use App\Models\Equipo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipo>
 */
class EquipoFactory extends Factory
{
    protected $model = Equipo::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'codigo' => strtoupper(fake()->unique()->bothify('EQP-####')),
            'nombre' => fake()->words(2, true),
            'tipo' => fake()->randomElement(['excavadora', 'camion_tolva', 'generador']),
            'marca' => fake()->company(),
            'modelo' => fake()->bothify('MOD-###'),
            'anio' => fake()->numberBetween(2015, 2026),
            'horometro_actual' => 1000.0,
            'intervalo_mantencion_horas' => 250.0,
            'ultimo_horometro_mantencion' => 900.0,
            'estado' => 'operativo',
        ];
    }
}
