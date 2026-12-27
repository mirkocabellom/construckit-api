<?php

namespace Database\Factories;

use App\Models\Equipo;
use App\Models\Mantencion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mantencion>
 */
class MantencionFactory extends Factory
{
    protected $model = Mantencion::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'equipo_id' => Equipo::factory(),
            'tipo' => 'preventiva',
            'estado' => 'programada',
            'horometro_programado' => 1150.0,
            'horometro_realizado' => null,
            'fecha_programada' => fake()->dateTimeBetween('now', '+2 months'),
            'fecha_realizada' => null,
            'costo' => null,
            'detalle' => fake()->sentence(),
        ];
    }
}
